<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TerminologyCategory;
use App\Models\TerminologyTerm;
use App\Services\Terminology\TerminologyLookup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TerminologyController extends Controller
{
    public function index()
    {
        $categories = TerminologyCategory::withCount('terms')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $terms = TerminologyTerm::with('mappings')->orderBy('term')->get()->groupBy('category');

        $systems = config('terminology.systems');

        return view('admin.terminology.index', compact('categories', 'terms', 'systems'));
    }

    public function store(Request $request)
    {
        $validSlugs = TerminologyCategory::pluck('slug')->toArray();

        $request->validate([
            'category' => ['required', 'string', Rule::in($validSlugs)],
            'term'     => 'required|string|max:255',
            'code'     => 'nullable|string|max:64',
            'display'  => 'nullable|string|max:255',
        ]);

        $term = trim($request->term);

        $exists = TerminologyTerm::where('category', $request->category)
            ->where('term', $term)
            ->exists();

        if ($exists) {
            return back()->with('error', '"' . $term . '" already exists in this category.');
        }

        $created = TerminologyTerm::create([
            'category' => $request->category,
            'term'     => $term,
        ]);

        // The code is only honoured if the box is actually bound to a system —
        // otherwise a caller could staple an arbitrary code onto a free-text box.
        $category = TerminologyCategory::where('slug', $request->category)->first();

        if ($request->filled('code') && $category?->isCoded()) {
            $created->addMapping($category->code_system, $request->code, $request->display);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id'      => $created->id,
                'term'    => $created->term,
                'system'  => $created->mappings->first()?->system,
                'code'    => $created->mappings->first()?->code,
                'display' => $created->mappings->first()?->display,
            ]);
        }

        return back();
    }

    /**
     * POST /admin/terminology/{terminologyTerm}/mapping — code a term saved uncoded.
     */
    public function storeMapping(Request $request, TerminologyTerm $terminologyTerm)
    {
        $request->validate([
            'code'    => 'required|string|max:64',
            'display' => 'nullable|string|max:255',
        ]);

        $category = $terminologyTerm->categoryModel;

        if (! $category?->isCoded()) {
            return response()->json(
                ['error' => 'This terminology box is not bound to a code system.'], 422
            );
        }

        $terminologyTerm->addMapping($category->code_system, $request->code, $request->display);

        if ($request->expectsJson()) {
            return response()->json([
                'system'  => $category->code_system,
                'code'    => $request->code,
                'display' => $request->display,
            ]);
        }

        return back()->with('success', '"' . $terminologyTerm->term . '" mapped to ' . $request->code . '.');
    }

    /**
     * DELETE /admin/terminology/{terminologyTerm}/mapping
     */
    public function destroyMapping(Request $request, TerminologyTerm $terminologyTerm)
    {
        $terminologyTerm->mappings()->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Mapping removed from "' . $terminologyTerm->term . '".');
    }

    /**
     * GET /admin/terminology/code-search?category=slug&q=text
     *
     * Searches whichever code system the box is bound to.
     */
    public function codeSearch(Request $request, TerminologyLookup $lookup)
    {
        $validSlugs = TerminologyCategory::pluck('slug')->toArray();

        $request->validate([
            'category' => ['required', Rule::in($validSlugs)],
            'q'        => 'nullable|string|max:100',
        ]);

        $category = TerminologyCategory::where('slug', $request->category)->first();

        if (! $category->isCoded()) {
            return response()->json(['system' => null, 'results' => []]);
        }

        return response()->json([
            'system'  => $category->code_system,
            'label'   => $category->codeSystemLabel(),
            'results' => $lookup->search($category->code_system, (string) $request->query('q', '')),
        ]);
    }

    public function destroy(TerminologyTerm $terminologyTerm)
    {
        $terminologyTerm->delete();

        if (request()->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Term deleted.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'slug'        => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:terminology_categories,slug'],
            'description' => 'nullable|string|max:255',
            'code_system' => ['nullable', Rule::in(array_keys(config('terminology.systems')))],
        ]);

        $maxOrder = TerminologyCategory::max('sort_order') ?? 0;

        TerminologyCategory::create([
            'name'        => $data['name'],
            'slug'        => $data['slug'],
            'description' => $data['description'] ?? null,
            'code_system' => $data['code_system'] ?? null,
            'is_system'   => false,
            'sort_order'  => $maxOrder + 1,
        ]);

        return back()->with('success', 'Terminology box "' . $data['name'] . '" created.');
    }

    public function destroyCategory(TerminologyCategory $terminologyCategory)
    {
        if ($terminologyCategory->is_system) {
            return back()->with('error', 'System terminology boxes cannot be deleted.');
        }

        if ($terminologyCategory->terms()->exists()) {
            return back()->with('error', 'Cannot delete "' . $terminologyCategory->name . '" — delete all its terms first.');
        }

        $terminologyCategory->delete();

        return back()->with('success', 'Terminology box "' . $terminologyCategory->name . '" deleted.');
    }

    /**
     * JSON autocomplete — GET /terminology/search?category=slug&q=text
     */
    public function search(Request $request)
    {
        $validSlugs = TerminologyCategory::pluck('slug')->toArray();

        $request->validate([
            'category' => ['required', Rule::in($validSlugs)],
            'q'        => 'nullable|string|max:100',
        ]);

        $terms = TerminologyTerm::where('category', $request->category)
            ->when($request->q, fn ($q) => $q->where('term', 'like', '%' . $request->q . '%'))
            ->orderBy('term')
            ->pluck('term');

        return response()->json($terms);
    }
}

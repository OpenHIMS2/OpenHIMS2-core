<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DrugName;
use App\Models\DrugNameDefault;
use App\Services\Terminology\RxNormLookup;
use Illuminate\Http\Request;

class DrugManagementController extends Controller
{
    private const TYPES  = ['Oral','S/C','IM','IV','S/L','Syrup','MDI','DPI','Suppository','LA'];
    private const UNITS  = ['mg','g','mcg','ml','tabs','item'];
    private const FREQS  = ['mane','nocte','bd','tds','daily','EOD','SOS'];

    // GET /admin/drugs
    public function index(RxNormLookup $rxnorm)
    {
        $drugs    = DrugName::orderBy('name')->with(['default', 'mappings'])->get();
        $defaults = $drugs->filter(fn($d) => $d->default !== null)->values();

        return view('admin.drugs.index', [
            'drugs'        => $drugs,
            'defaults'     => $defaults,
            'types'        => self::TYPES,
            'units'        => self::UNITS,
            'freqs'        => self::FREQS,
            'rxnormSynced' => $rxnorm->isSynced(),
            'rxnormCount'  => $rxnorm->count(),
        ]);
    }

    // POST /admin/drugs
    public function storeDrug(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:200|unique:drug_names,name',
            'rxnorm_code'    => 'nullable|string|max:64',
            'rxnorm_display' => 'nullable|string|max:255',
        ]);

        $drug = DrugName::create(['name' => trim($data['name'])]);

        // A drug can be saved uncoded — the terminology server may be unreachable,
        // or the drug may genuinely have no RxNorm concept. It is then flagged as
        // uncoded in the list and can be mapped later.
        if (! empty($data['rxnorm_code'])) {
            $drug->addMapping('rxnorm', $data['rxnorm_code'], $data['rxnorm_display'] ?? null);
        }

        return back()->with('success', empty($data['rxnorm_code'])
            ? 'Drug "' . $drug->name . '" added — not coded to RxNorm.'
            : 'Drug "' . $drug->name . '" added, mapped to RxNorm ' . $data['rxnorm_code'] . '.');
    }

    // POST /admin/drugs/{drug}/mapping — code a drug that was saved uncoded
    public function storeMapping(Request $request, DrugName $drug)
    {
        $data = $request->validate([
            'rxnorm_code'    => 'required|string|max:64',
            'rxnorm_display' => 'nullable|string|max:255',
        ]);

        $drug->addMapping('rxnorm', $data['rxnorm_code'], $data['rxnorm_display'] ?? null);

        if ($request->expectsJson()) {
            return response()->json(['code' => $data['rxnorm_code'], 'display' => $data['rxnorm_display'] ?? null]);
        }

        return back()->with('success', '"' . $drug->name . '" mapped to RxNorm ' . $data['rxnorm_code'] . '.');
    }

    // DELETE /admin/drugs/{drug}/mapping
    public function destroyMapping(Request $request, DrugName $drug)
    {
        $drug->mappings()->where('system', 'rxnorm')->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'RxNorm mapping removed from "' . $drug->name . '".');
    }

    // DELETE /admin/drugs/{drug}
    public function destroyDrug(DrugName $drug)
    {
        $name = $drug->name;
        $drug->delete();

        return back()->with('success', '"' . $name . '" removed.');
    }

    // POST /admin/drugs/defaults
    public function storeDefault(Request $request)
    {
        $request->validate([
            'drug_name_id' => 'required|exists:drug_names,id',
            'type'         => 'required|in:' . implode(',', self::TYPES),
            'dose'         => 'required|string|max:50',
            'unit'         => 'required|in:' . implode(',', self::UNITS),
            'frequency'    => 'required|in:' . implode(',', self::FREQS),
            'duration'     => 'nullable|string|max:50',
        ]);

        DrugNameDefault::updateOrCreate(
            ['drug_name_id' => $request->drug_name_id],
            $request->only(['type', 'dose', 'unit', 'frequency', 'duration'])
        );

        return back()->with('success', 'Default saved.');
    }

    // DELETE /admin/drugs/defaults/{drugDefault}
    public function destroyDefault(DrugNameDefault $drugDefault)
    {
        $drugDefault->delete();

        return back()->with('success', 'Default removed.');
    }

    // GET /admin/drugs/rxnorm-search?q= — RxNorm concept picker
    public function rxnormSearch(Request $request, RxNormLookup $rxnorm)
    {
        $request->validate(['q' => 'nullable|string|max:100']);

        return response()->json([
            'synced'  => $rxnorm->isSynced(),
            'results' => $rxnorm->search((string) $request->query('q', '')),
        ]);
    }

    // GET /drugs/search?q=  — JSON autocomplete for clinical forms
    public function search(Request $request)
    {
        $q = trim($request->query('q', ''));

        $names = DrugName::when($q, fn($query) => $query->where('name', 'like', '%' . $q . '%'))
            ->orderBy('name')
            ->pluck('name');

        return response()->json($names);
    }
}

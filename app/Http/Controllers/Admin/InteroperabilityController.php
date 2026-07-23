<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\ConceptMapping;
use App\Models\DrugName;
use App\Models\Institution;
use App\Models\TerminologyTerm;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InteroperabilityController extends Controller
{
    public function index()
    {
        return view('admin.interoperability.index', [
            'keys'         => ApiKey::with(['institution', 'creator'])->latest()->get(),
            'scopes'       => ApiKey::SCOPES,
            'resources'    => config('fhir.resources'),
            'institutions' => Institution::orderBy('name')->get(),
            'baseUrl'      => url('/fhir'),
            'coverage'     => $this->codingCoverage(),
        ]);
    }

    /**
     * How much of the dictionary is actually coded. An integration is only as
     * useful as the codes behind it, so this is the first thing an admin should
     * see on this page — a FHIR API over uncoded free text interoperates with
     * nothing.
     */
    private function codingCoverage(): array
    {
        $drugs      = DrugName::count();
        $codedDrugs = ConceptMapping::where('mappable_type', DrugName::class)->distinct('mappable_id')->count('mappable_id');

        // Only terms in boxes bound to a code system can be coded at all.
        $codedBoxes = array_keys(config('terminology.category_defaults'));
        $terms      = TerminologyTerm::whereIn('category', $codedBoxes)->count();
        $codedTerms = ConceptMapping::where('mappable_type', TerminologyTerm::class)->distinct('mappable_id')->count('mappable_id');

        return [
            'drugs'        => ['total' => $drugs, 'coded' => $codedDrugs, 'pct' => $drugs ? round($codedDrugs / $drugs * 100) : 0],
            'terms'        => ['total' => $terms, 'coded' => $codedTerms, 'pct' => $terms ? round($codedTerms / $terms * 100) : 0],
        ];
    }

    /**
     * POST /admin/interoperability/keys
     *
     * The plaintext key is flashed to the session and shown once. It is not
     * stored, so it cannot be shown again — if the integrator loses it, issue
     * a new one.
     */
    public function storeKey(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:120',
            'scopes'         => 'required|array|min:1',
            'scopes.*'       => ['string', Rule::in(array_keys(ApiKey::SCOPES))],
            'institution_id' => 'nullable|exists:institutions,id',
            'expires_at'     => 'nullable|date|after:today',
        ]);

        [$key, $plain] = ApiKey::generate([
            'name'           => $data['name'],
            'scopes'         => $data['scopes'],
            'institution_id' => $data['institution_id'] ?? null,
            'expires_at'     => $data['expires_at'] ?? null,
            'created_by'     => $request->user()->id,
        ]);

        return back()
            ->with('new_api_key', $plain)
            ->with('success', 'API key "' . $key->name . '" created. Copy it now — it will not be shown again.');
    }

    /** POST /admin/interoperability/keys/{apiKey}/revoke */
    public function revokeKey(ApiKey $apiKey)
    {
        if ($apiKey->isRevoked()) {
            return back()->with('error', 'That key is already revoked.');
        }

        $apiKey->update(['revoked_at' => now()]);

        return back()->with('success', '"' . $apiKey->name . '" revoked. Any system using it will now be refused.');
    }

    /** DELETE /admin/interoperability/keys/{apiKey} */
    public function destroyKey(ApiKey $apiKey)
    {
        $name = $apiKey->name;
        $apiKey->delete();

        return back()->with('success', '"' . $name . '" deleted.');
    }
}

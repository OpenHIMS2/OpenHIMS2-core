<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\SurgeryCase;
use App\Models\UnitView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OrthoController extends Controller
{
    // -----------------------------------------------------------------------
    // Guards
    // -----------------------------------------------------------------------

    private function authorizeView(UnitView $unitView): void
    {
        if (!Auth::user()->views->contains('id', $unitView->id)) {
            abort(403);
        }
    }

    /** Only the Ortho doctor view may create/edit cases and change surgery status. */
    private function isDoctor(UnitView $unitView): bool
    {
        return $unitView->viewTemplate->code === 'ortho-doctor';
    }

    private function authorizeDoctor(UnitView $unitView): void
    {
        $this->authorizeView($unitView);

        if (!$this->isDoctor($unitView)) {
            abort(403, 'This view is read-only.');
        }
    }

    /** A case is only reachable from a view attached to the same unit. */
    private function authorizeCase(UnitView $unitView, SurgeryCase $surgeryCase): void
    {
        abort_if($surgeryCase->unit_id !== $unitView->unit_id, 403, 'That case belongs to another unit.');
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/ortho/cases  — AJAX register list (partial HTML)
    // -----------------------------------------------------------------------
    public function caseList(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);
        $unitView->load('viewTemplate');

        $type = in_array($request->input('type'), SurgeryCase::TYPES, true)
            ? $request->input('type')
            : 'THR';

        $base = SurgeryCase::where('unit_id', $unitView->unit_id);

        // Tab counts respect the filters, so a tab shows how many matches it holds.
        $counts = [];
        foreach (SurgeryCase::TYPES as $t) {
            $counts[$t] = (clone $base)
                ->where('arthroplasty_type', $t)
                ->tap(fn ($q) => $this->applyFilters($q, $request))
                ->count();
        }

        $cases = $base
            ->where('arthroplasty_type', $type)
            ->tap(fn ($q) => $this->applyFilters($q, $request))
            ->with('patient')
            ->orderByDesc('reg_year')
            ->orderByDesc('reg_seq')
            ->paginate(10)
            ->withQueryString();

        $canEdit = $this->isDoctor($unitView);

        return view('clinical.ortho._case_list', compact('cases', 'counts', 'type', 'unitView', 'canEdit'));
    }

    /** Shared search + filter clauses for the register. */
    private function applyFilters($query, Request $request): void
    {
        $search = trim((string) $request->input('search'));
        $status = $request->input('status');
        $cat    = $request->input('cat');
        $side   = $request->input('side');
        $year   = $request->input('year');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reg_no', 'like', "%{$search}%")
                  ->orWhere('clinic_no', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($p) use ($search) {
                      $p->where('name', 'like', "%{$search}%")
                        ->orWhere('nic', 'like', "%{$search}%")
                        ->orWhere('phn', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%");
                  });
            });
        }

        if ($status === 'done')    { $query->where('surgery_done', true); }
        if ($status === 'pending') { $query->where('surgery_done', false); }

        if (array_key_exists($cat, SurgeryCase::CATEGORIES)) {
            $query->where('surgery_category', $cat);
        }

        if (in_array($side, ['left', 'right'], true)) {
            $query->where('side', $side);
        }

        if (ctype_digit((string) $year)) {
            $query->where('reg_year', (int) $year);
        }
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/ortho/patient-search  — AJAX patient lookup for a new case
    // -----------------------------------------------------------------------
    public function patientSearch(Request $request, UnitView $unitView)
    {
        $this->authorizeDoctor($unitView);

        $search = trim((string) $request->input('q'));
        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        $patients = Patient::where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nic', 'like', "%{$search}%")
                  ->orWhere('phn', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get();

        // Flag patients who already hold a case in this unit, so the doctor does not double-register.
        $existing = SurgeryCase::where('unit_id', $unitView->unit_id)
            ->whereIn('patient_id', $patients->pluck('id'))
            ->pluck('reg_no', 'patient_id');

        return response()->json($patients->map(fn ($p) => [
            'id'            => $p->id,
            'name'          => $p->name,
            'phn'           => $p->phn,
            'nic'           => $p->nic,
            'mobile'        => $p->mobile,
            'gender'        => $p->gender,
            'age'           => $p->computed_age,
            'existing_case' => $existing[$p->id] ?? null,
        ]));
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/ortho/reg-no  — AJAX: next number for a type, or is one taken?
    // -----------------------------------------------------------------------
    public function regNo(Request $request, UnitView $unitView)
    {
        $this->authorizeDoctor($unitView);

        $type = $request->input('type');
        if (!in_array($type, SurgeryCase::TYPES, true)) {
            return response()->json(['message' => 'Unknown surgery type.'], 422);
        }

        // Asking whether a specific number is free (called just before save).
        if ($regNo = trim((string) $request->input('reg_no'))) {
            $taken = SurgeryCase::where('reg_no', $regNo)
                ->when($request->input('exclude_id'), fn ($q, $id) => $q->where('id', '!=', $id))
                ->exists();

            return response()->json(['reg_no' => $regNo, 'taken' => $taken]);
        }

        // Otherwise: suggest the next number for this type.
        $year = (int) date('Y');

        return response()->json([
            'reg_no' => SurgeryCase::formatRegNo($type, SurgeryCase::nextRegSeq($type, $year), $year),
            'taken'  => false,
        ]);
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/ortho/cases  — create a case, for an existing patient
    // or for one registered inline in the same modal.
    // -----------------------------------------------------------------------
    public function store(Request $request, UnitView $unitView)
    {
        $this->authorizeDoctor($unitView);

        $isNewPatient = $request->input('patient_mode') === 'new';

        // Validate the surgical fields first, so a bad case never leaves an orphan patient.
        $data = $this->validateCase($request, $unitView);

        if ($isNewPatient) {
            // Same duplicate rule as the OpenHIMS2 registration form: NIC, then mobile.
            // Checked before validation, so the doctor gets the "already registered"
            // panel (with the option to use that patient) rather than a field error.
            if ($existing = $this->findDuplicatePatient($request)) {
                return back()
                    ->withInput()
                    ->with('duplicate_patient', $existing)
                    ->with('duplicate_existing_case', SurgeryCase::where('unit_id', $unitView->unit_id)
                        ->where('patient_id', $existing->id)
                        ->value('reg_no'));
            }

            $patient = Patient::create($this->validatePatient($request));
            $data['patient_id'] = $patient->id;
        }

        $case = SurgeryCase::createWithRegNo([
            'patient_id'        => $data['patient_id'],
            'unit_id'           => $unitView->unit_id,
            'arthroplasty_type' => $data['arthroplasty_type'],
            'surgery_category'  => $data['surgery_category'],
            'side'              => $data['side'],
            'implant_detail'    => $data['implant_detail']    ?? null,
            'indication'        => $data['indication']        ?? null,
            'clinic_no'         => $data['clinic_no']         ?? null,
            'blood_group'       => $data['blood_group']       ?? null,
            'comorbidities'     => $data['comorbidities']     ?? [],
            'comorbidity_other' => $data['comorbidity_other'] ?? null,
            'anticoagulants'    => $data['anticoagulants']    ?? [],
            'referrals'         => $this->normalizeReferrals($request),
            'created_by'        => Auth::id(),
        ], $request->input('reg_no'));

        return redirect()
            ->route('clinical.ortho.case', [$unitView->id, $case->id])
            ->with('success', 'Surgery case ' . $case->reg_no . ' registered.');
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/ortho/case/{surgeryCase}  — case record
    // -----------------------------------------------------------------------
    public function show(UnitView $unitView, SurgeryCase $surgeryCase)
    {
        $this->authorizeView($unitView);
        $this->authorizeCase($unitView, $surgeryCase);

        $unitView->load('unit.institution', 'viewTemplate');
        $surgeryCase->load('patient', 'createdBy');

        $canEdit   = $this->isDoctor($unitView);
        $pageTitle = $surgeryCase->reg_no . ' — ' . $surgeryCase->patient->name;

        return view('clinical.ortho.case', compact('unitView', 'surgeryCase', 'canEdit', 'pageTitle'));
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/ortho/case/{surgeryCase}/edit
    // -----------------------------------------------------------------------
    public function edit(UnitView $unitView, SurgeryCase $surgeryCase)
    {
        $this->authorizeDoctor($unitView);
        $this->authorizeCase($unitView, $surgeryCase);

        $unitView->load('unit.institution', 'viewTemplate');
        $surgeryCase->load('patient');

        $pageTitle = 'Edit ' . $surgeryCase->reg_no;

        return view('clinical.ortho.edit', compact('unitView', 'surgeryCase', 'pageTitle'));
    }

    // -----------------------------------------------------------------------
    // PATCH /{unitView}/ortho/case/{surgeryCase}
    // The registration number and the surgery type are permanent once saved.
    // -----------------------------------------------------------------------
    public function update(Request $request, UnitView $unitView, SurgeryCase $surgeryCase)
    {
        $this->authorizeDoctor($unitView);
        $this->authorizeCase($unitView, $surgeryCase);

        $request->merge(['arthroplasty_type' => $surgeryCase->arthroplasty_type]);
        $data = $this->validateCase($request, $unitView, $surgeryCase);

        $surgeryCase->update([
            'surgery_category'  => $data['surgery_category'],
            'side'              => $data['side'],
            'implant_detail'    => $data['implant_detail']    ?? null,
            'indication'        => $data['indication']        ?? null,
            'clinic_no'         => $data['clinic_no']         ?? null,
            'blood_group'       => $data['blood_group']       ?? null,
            'comorbidities'     => $data['comorbidities']     ?? [],
            'comorbidity_other' => $data['comorbidity_other'] ?? null,
            'anticoagulants'    => $data['anticoagulants']    ?? [],
            'referrals'         => $this->normalizeReferrals($request),
        ]);

        return redirect()
            ->route('clinical.ortho.case', [$unitView->id, $surgeryCase->id])
            ->with('success', 'Case ' . $surgeryCase->reg_no . ' updated.');
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/ortho/case/{surgeryCase}/surgery  — mark done / revert
    // -----------------------------------------------------------------------
    public function surgeryStatus(Request $request, UnitView $unitView, SurgeryCase $surgeryCase)
    {
        $this->authorizeDoctor($unitView);
        $this->authorizeCase($unitView, $surgeryCase);

        $data = $request->validate([
            'action'       => ['required', Rule::in(['done', 'undo'])],
            'surgery_date' => 'nullable|date|before_or_equal:today',
        ]);

        if ($data['action'] === 'done') {
            $surgeryCase->update([
                'surgery_done' => true,
                'surgery_date' => $data['surgery_date'] ?? now()->toDateString(),
            ]);
            $message = 'Marked as surgery done.';
        } else {
            $surgeryCase->update(['surgery_done' => false, 'surgery_date' => null]);
            $message = 'Reverted to pending.';
        }

        return back()->with('success', $message);
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/ortho/case/{surgeryCase}/referrals
    // The one write a nurse owns: ticking off pre-op referrals & investigations.
    // -----------------------------------------------------------------------
    public function updateReferrals(Request $request, UnitView $unitView, SurgeryCase $surgeryCase)
    {
        $this->authorizeView($unitView);
        $this->authorizeCase($unitView, $surgeryCase);

        $surgeryCase->update(['referrals' => $this->normalizeReferrals($request)]);

        return back()->with('success', 'Referrals & investigations updated.');
    }

    // -----------------------------------------------------------------------
    // Shared validation / shaping
    // -----------------------------------------------------------------------

    private function validateCase(Request $request, UnitView $unitView, ?SurgeryCase $existing = null): array
    {
        $type = $request->input('arthroplasty_type');

        $rules = [
            'arthroplasty_type' => ['required', Rule::in(SurgeryCase::TYPES)],
            'surgery_category'  => ['required', Rule::in(array_keys(SurgeryCase::CATEGORIES))],
            'side'              => ['required', Rule::in(['left', 'right'])],
            'implant_detail'    => ['nullable', Rule::in(SurgeryCase::implantsFor((string) $type))],
            'indication'        => 'nullable|string|max:255',
            'clinic_no'         => 'nullable|string|max:50',
            'blood_group'       => ['nullable', Rule::in(SurgeryCase::BLOOD_GROUPS)],
            'comorbidities'     => 'nullable|array',
            'comorbidities.*'   => Rule::in(SurgeryCase::COMORBIDITIES),
            'comorbidity_other' => 'nullable|string|max:255',
            'anticoagulants'    => 'nullable|array',
            'anticoagulants.*'  => Rule::in(SurgeryCase::ANTICOAGULANTS),
            'referrals'         => 'nullable|array',
        ];

        // The patient and the number are only settable at creation time.
        if (!$existing) {
            // A patient is either picked from the register, or created inline below.
            $rules['patient_id'] = $request->input('patient_mode') === 'new'
                ? 'nullable'
                : 'required|exists:patients,id';

            $rules['reg_no'] = [
                'nullable', 'string', 'max:30',
                Rule::unique('surgery_cases', 'reg_no'),
            ];
        }

        return $request->validate($rules);
    }

    /**
     * Fields for a patient registered from inside the New surgery case modal.
     * Mirrors PatientController::store, minus the queue/visit details.
     */
    private function validatePatient(Request $request): array
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'phn'             => 'nullable|string|max:20|unique:patients,phn',
            'dob'             => 'nullable|date|before:today',
            'age'             => 'nullable|integer|min:0|max:150',
            'gender'          => 'required|in:male,female,other',
            'nic'             => 'nullable|string|max:20|unique:patients,nic',
            'mobile'          => 'nullable|string|max:20|unique:patients,mobile',
            'guardian_nic'    => 'nullable|string|max:20',
            'guardian_mobile' => 'nullable|string|max:20',
            'address'         => 'required|string|max:1000',
        ]);

        // Empty strings would collide on the unique indexes — store them as NULL.
        foreach (['phn', 'nic', 'mobile'] as $field) {
            $data[$field] = ($data[$field] ?? null) ?: null;
        }

        return $data;
    }

    /** An existing patient with the same NIC or mobile, if any. */
    private function findDuplicatePatient(Request $request): ?Patient
    {
        $nic    = trim((string) $request->input('nic'));
        $mobile = trim((string) $request->input('mobile'));

        $byNic = $nic ? Patient::where('nic', $nic)->first() : null;

        return $byNic ?? ($mobile ? Patient::where('mobile', $mobile)->first() : null);
    }

    /** Shape the referral checkboxes into {item: {done, date}}, dropping unticked items. */
    private function normalizeReferrals(Request $request): array
    {
        $input = (array) $request->input('referrals', []);
        $out   = [];

        foreach (SurgeryCase::REFERRALS as $item) {
            $entry = $input[$item] ?? null;
            if (!is_array($entry) || empty($entry['done'])) {
                continue;
            }

            $date = $entry['date'] ?? null;
            $out[$item] = [
                'done' => true,
                'date' => ($date && strtotime($date)) ? date('Y-m-d', strtotime($date)) : null,
            ];
        }

        return $out;
    }
}

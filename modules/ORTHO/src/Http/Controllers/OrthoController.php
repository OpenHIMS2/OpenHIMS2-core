<?php

namespace App\Modules\ORTHO\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\UnitView;
use App\Modules\ORTHO\Models\SurgeryCase;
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
            ->with('patient.allergies')
            // Order: priority cases first, then by number of postponements, then oldest.
            ->orderByDesc('is_priority')
            ->orderByRaw('COALESCE(JSON_LENGTH(postponements), 0) DESC')
            ->orderBy('reg_year')
            ->orderBy('reg_seq')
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
            $this->syncPatientAllergies($request, $patient);
            $data['patient_id'] = $patient->id;
        }

        $case = SurgeryCase::createWithRegNo([
            'patient_id'        => $data['patient_id'],
            'unit_id'           => $unitView->unit_id,
            'arthroplasty_type' => $data['arthroplasty_type'],
            'surgery_category'  => $data['surgery_category'],
            'is_priority'       => $request->boolean('is_priority'),
            'side'              => $data['side'],
            'implant_detail'    => $data['implant_detail']    ?? null,
            'indication'        => $this->resolveIndication($data),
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
    // GET /{unitView}/ortho/statistics  — analytics for this unit's register
    // -----------------------------------------------------------------------
    public function statistics(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);
        $unitView->load('unit.institution', 'viewTemplate');

        // Optional registration-date range. Bad input is ignored, not fatal.
        $from = ($d = $request->input('from')) && strtotime($d) ? date('Y-m-d', strtotime($d)) : null;
        $to   = ($d = $request->input('to'))   && strtotime($d) ? date('Y-m-d', strtotime($d)) : null;

        // Optional arthroplasty-type filter — null means "all types".
        $type = in_array($request->input('type'), SurgeryCase::TYPES, true)
            ? $request->input('type')
            : null;

        $cases = SurgeryCase::where('unit_id', $unitView->unit_id)
            ->when($type, fn ($q) => $q->where('arthroplasty_type', $type))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to,   fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->with('patient')
            ->get();

        $stats     = $this->buildStatistics($cases);
        $pageTitle = 'Statistics — ' . $unitView->unit->name;

        return view('clinical.ortho.statistics', compact('unitView', 'stats', 'pageTitle', 'from', 'to', 'type'));
    }

    /** Crunch a unit's surgery cases into the numbers the dashboard renders. */
    private function buildStatistics($cases): array
    {
        $total   = $cases->count();
        $done    = $cases->where('surgery_done', true)->count();
        $pending = $total - $done;

        // ── Postponements ──────────────────────────────────────────────────
        $postponedCases = $cases->filter(fn ($c) => !empty($c->postponements));
        $reasonCounts   = array_fill_keys(SurgeryCase::POSTPONE_REASONS, 0);
        foreach ($postponedCases as $c) {
            foreach ($c->postponements as $p) {
                $r = $p['reason'] ?? 'Other';
                $reasonCounts[$r] = ($reasonCounts[$r] ?? 0) + 1;
            }
        }
        $postponeEvents = array_sum($reasonCounts);

        // ── Demographics ───────────────────────────────────────────────────
        $ages   = $cases->map(fn ($c) => $c->patient?->computed_age)->filter(fn ($a) => $a !== null)->values();
        $ageBands = ['<40' => 0, '40–49' => 0, '50–59' => 0, '60–69' => 0, '70–79' => 0, '80+' => 0];
        foreach ($ages as $a) {
            $key = $a < 40 ? '<40' : ($a < 50 ? '40–49' : ($a < 60 ? '50–59'
                 : ($a < 70 ? '60–69' : ($a < 80 ? '70–79' : '80+'))));
            $ageBands[$key]++;
        }

        $sexMap = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];
        $sex    = array_fill_keys(array_values($sexMap), 0);
        foreach ($cases as $c) {
            $label = $sexMap[$c->patient?->gender] ?? 'Other';
            $sex[$label]++;
        }
        $sex = array_filter($sex);   // drop empty buckets

        // ── Procedure mix ──────────────────────────────────────────────────
        $byType = [];
        foreach (SurgeryCase::TYPES as $t) {
            $n = $cases->where('arthroplasty_type', $t)->count();
            if ($n) { $byType[$t] = $n; }
        }

        $byCat = [
            'New'      => $cases->where('surgery_category', 'new')->count(),
            'Revision' => $cases->where('surgery_category', 'revision')->count(),
        ];
        $byCat = array_filter($byCat);

        $bySide = [
            'Left'  => $cases->where('side', 'left')->count(),
            'Right' => $cases->where('side', 'right')->count(),
        ];
        $bySide = array_filter($bySide);

        $implants = $cases->filter(fn ($c) => $c->implant_detail)
            ->groupBy('implant_detail')->map->count()->sortDesc()->toArray();

        // ── Comorbidity prevalence ─────────────────────────────────────────
        $comorb = array_fill_keys(SurgeryCase::COMORBIDITIES, 0);
        foreach ($cases as $c) {
            foreach ((array) $c->comorbidities as $cm) {
                $comorb[$cm] = ($comorb[$cm] ?? 0) + 1;
            }
        }
        $comorb = array_filter($comorb);
        arsort($comorb);

        $anticoag = $cases->filter(fn ($c) => !empty($c->anticoagulants))->count();

        // ── Waiting time (registration → surgery, or → today if pending) ───
        $doneWaits = $cases->where('surgery_done', true)->filter(fn ($c) => $c->surgery_date)
            ->map(fn ($c) => (int) $c->created_at->startOfDay()->diffInDays($c->surgery_date->startOfDay()));

        $pendingCases = $cases->where('surgery_done', false);
        $pendingWaits = $pendingCases
            ->map(fn ($c) => (int) $c->created_at->startOfDay()->diffInDays(now()->startOfDay()));

        $waitBands = ['<1 mo' => 0, '1–3 mo' => 0, '3–6 mo' => 0, '6–12 mo' => 0, '>12 mo' => 0];
        foreach ($pendingWaits as $d) {
            $m = $d / 30;
            $key = $m < 1 ? '<1 mo' : ($m < 3 ? '1–3 mo' : ($m < 6 ? '3–6 mo' : ($m < 12 ? '6–12 mo' : '>12 mo')));
            $waitBands[$key]++;
        }

        $longestCase = $pendingCases->sortBy('created_at')->first();
        $longest = $longestCase ? [
            'name' => $longestCase->patient?->name ?? '—',
            'reg'  => $longestCase->reg_no,
            'days' => (int) $longestCase->created_at->startOfDay()->diffInDays(now()->startOfDay()),
        ] : null;

        return [
            'kpi' => [
                'total'          => $total,
                'done'           => $done,
                'pending'        => $pending,
                'postponed'      => $postponedCases->count(),
                'postponeEvents' => $postponeEvents,
                'revisionRate'   => $total ? round(($byCat['Revision'] ?? 0) / $total * 100) : 0,
                'avgAge'         => $ages->count() ? round($ages->avg(), 1) : null,
                'avgPendingWait' => $pendingWaits->count() ? (int) round($pendingWaits->avg()) : null,
                'medianDoneWait' => $this->median($doneWaits),
                'avgDoneWait'    => $doneWaits->count() ? (int) round($doneWaits->avg()) : null,
            ],
            'type'          => $byType,
            'sex'           => $sex,
            'category'      => $byCat,
            'side'          => $bySide,
            'age'           => $ageBands,
            'implants'      => $implants,
            'comorbidities' => $comorb,
            'anticoag'      => $anticoag,
            'postpone'      => ['reasons' => array_filter($reasonCounts), 'longest' => $longest],
            'wait'          => ['bands' => $waitBands, 'longest' => $longest],
        ];
    }

    private function median($collection): ?int
    {
        $values = $collection->sort()->values();
        $n = $values->count();
        if ($n === 0) {
            return null;
        }
        $mid = intdiv($n, 2);
        return (int) round($n % 2 ? $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2);
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/ortho/case/{surgeryCase}  — case record
    // -----------------------------------------------------------------------
    public function show(UnitView $unitView, SurgeryCase $surgeryCase)
    {
        $this->authorizeView($unitView);
        $this->authorizeCase($unitView, $surgeryCase);

        $unitView->load('unit.institution', 'viewTemplate');
        $surgeryCase->load('patient.allergies', 'createdBy');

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
        $surgeryCase->load('patient.allergies');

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
        $request->validate(['allergies' => 'nullable|string|max:1000']);

        // Allergies live on the shared patient record, edited here for convenience.
        $surgeryCase->loadMissing('patient.allergies');
        $this->syncPatientAllergies($request, $surgeryCase->patient);

        $surgeryCase->update([
            'surgery_category'  => $data['surgery_category'],
            'is_priority'       => $request->boolean('is_priority'),
            'side'              => $data['side'],
            'implant_detail'    => $data['implant_detail']    ?? null,
            'indication'        => $this->resolveIndication($data),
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
    // DELETE /{unitView}/ortho/case/{surgeryCase}
    // The patient record is shared and is left untouched — only the case is removed.
    // -----------------------------------------------------------------------
    public function destroy(UnitView $unitView, SurgeryCase $surgeryCase)
    {
        $this->authorizeDoctor($unitView);
        $this->authorizeCase($unitView, $surgeryCase);

        $regNo = $surgeryCase->reg_no;
        $surgeryCase->delete();

        return redirect()
            ->route('clinical.show', $unitView->id)
            ->with('success', 'Surgery case ' . $regNo . ' deleted.');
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
    // POST /{unitView}/ortho/case/{surgeryCase}/postpone
    // Record a postponement (reason + date) against a still-pending case.
    // -----------------------------------------------------------------------
    public function postpone(Request $request, UnitView $unitView, SurgeryCase $surgeryCase)
    {
        $this->authorizeDoctor($unitView);
        $this->authorizeCase($unitView, $surgeryCase);

        if ($surgeryCase->surgery_done) {
            return back()->with('error', 'A completed surgery cannot be postponed.');
        }

        $data = $request->validate([
            'reason'       => ['required', Rule::in(SurgeryCase::POSTPONE_REASONS)],
            'reason_other' => ['nullable', 'required_if:reason,Other', 'string', 'max:255'],
            'postponed_on' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $entries   = $surgeryCase->postponements ?? [];
        $entries[] = [
            'date'         => date('Y-m-d', strtotime($data['postponed_on'])),
            'reason'       => $data['reason'],
            'reason_other' => $data['reason'] === 'Other' ? trim($data['reason_other']) : null,
            'by'           => Auth::user()->name,
            'at'           => now()->toDateTimeString(),
        ];

        $surgeryCase->update(['postponements' => $entries]);

        return back()->with('success', 'Surgery postponed — reason recorded.');
    }

    // -----------------------------------------------------------------------
    // DELETE /{unitView}/ortho/case/{surgeryCase}/postpone/{index}
    // Remove a single postponement note (identified by its position in the list).
    // -----------------------------------------------------------------------
    public function removePostponement(UnitView $unitView, SurgeryCase $surgeryCase, int $index)
    {
        $this->authorizeDoctor($unitView);
        $this->authorizeCase($unitView, $surgeryCase);

        $entries = $surgeryCase->postponements ?? [];

        if (!array_key_exists($index, $entries)) {
            return back()->with('error', 'That postponement note no longer exists.');
        }

        unset($entries[$index]);
        $surgeryCase->update(['postponements' => array_values($entries)]);

        return back()->with('success', 'Postponement note removed.');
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
            'is_priority'       => 'nullable|boolean',
            'side'              => ['required', Rule::in(['left', 'right'])],
            'implant_detail'    => ['nullable', Rule::in(SurgeryCase::implantsFor((string) $type))],
            'indication'        => ['nullable', Rule::in(SurgeryCase::INDICATIONS)],
            'indication_other'  => ['nullable', 'required_if:indication,Other', 'string', 'max:255'],
            // Clinic number is mandatory when registering a new case; left editable
            // (but not forced) on an existing case that may predate the requirement.
            'clinic_no'         => $existing ? 'nullable|string|max:50' : 'required|string|max:50',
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
            // Age is mandatory, but a DOB supplies it (the modal computes age from DOB).
            'age'             => 'required_without:dob|integer|min:0|max:150',
            'gender'          => 'required|in:male,female,other',
            'nic'             => 'nullable|string|max:20|unique:patients,nic',
            // Mobile is mandatory for an adult; an under-16 patient carries a guardian mobile instead.
            'mobile'          => 'required_without:guardian_mobile|string|max:20|unique:patients,mobile',
            'guardian_nic'    => 'nullable|string|max:20',
            'guardian_mobile' => 'nullable|string|max:20',
            'address'         => 'required|string|max:1000',
            'allergies'       => 'nullable|string|max:1000',
        ]);

        // Allergies live in patient_allergies, not on the patient row — saved separately.
        unset($data['allergies']);

        // Empty strings would collide on the unique indexes — store them as NULL.
        foreach (['phn', 'nic', 'mobile'] as $field) {
            $data[$field] = ($data[$field] ?? null) ?: null;
        }

        return $data;
    }

    /**
     * Reconcile a patient's allergies against the comma-separated "allergies"
     * field (used by both the New patient form and the case-edit page): add the
     * ones now listed, drop the ones removed. Trimmed, de-duplicated, capped.
     * For a freshly created patient this is simply an insert.
     */
    private function syncPatientAllergies(Request $request, Patient $patient): void
    {
        $allergens = collect(preg_split('/[,\n]+/', (string) $request->input('allergies', '')))
            ->map(fn ($a) => trim($a))
            ->filter()
            ->unique(fn ($a) => mb_strtolower($a))
            ->map(fn ($a) => mb_substr($a, 0, 255))
            ->take(50)
            ->values();

        $keep = $allergens->map(fn ($a) => mb_strtolower($a));

        // Drop allergies no longer listed (case-insensitive match).
        foreach ($patient->allergies as $existing) {
            if (!$keep->contains(mb_strtolower($existing->allergen))) {
                $existing->delete();
            }
        }

        // Add the newly listed ones.
        $allergens->each(fn ($allergen) => $patient->allergies()->firstOrCreate([
            'allergen' => $allergen,
        ]));
    }

    /** An existing patient with the same NIC or mobile, if any. */
    private function findDuplicatePatient(Request $request): ?Patient
    {
        $nic    = trim((string) $request->input('nic'));
        $mobile = trim((string) $request->input('mobile'));

        $byNic = $nic ? Patient::where('nic', $nic)->first() : null;

        return $byNic ?? ($mobile ? Patient::where('mobile', $mobile)->first() : null);
    }

    /** The indication is a picked list value, or the free text typed for "Other". */
    private function resolveIndication(array $data): ?string
    {
        $indication = $data['indication'] ?? null;

        if ($indication === 'Other') {
            return trim($data['indication_other'] ?? '') ?: 'Other';
        }

        return $indication ?: null;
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

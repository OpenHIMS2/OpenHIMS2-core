<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Models\BloodPressureReading;
use App\Models\ClinicVisit;
use App\Models\Patient;
use App\Models\Unit;
use App\Models\UnitView;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    // -----------------------------------------------------------------------
    // Helper: ensure the authenticated user owns this UnitView
    // -----------------------------------------------------------------------
    private function authorizeView(UnitView $unitView): void
    {
        if (!Auth::user()->views->contains('id', $unitView->id)) {
            abort(403);
        }
    }

    // -----------------------------------------------------------------------
    // The registration record — who the patient is, and nothing about why they
    // attended. Shared by every path that writes a patient (the GMC register
    // page, the pure registration page, the edit page, a module's own modal)
    // so the same field validates the same way wherever it is entered.
    //
    // Coded fields validate against config/patients.php, which is also what the
    // FHIR mapper reads: a value that passes here is a value the API can export.
    // -----------------------------------------------------------------------
    private function registrationRules(?Patient $patient = null): array
    {
        $ignore = $patient ? ",{$patient->id}" : '';

        return [
            // Patient.name
            'name'                  => 'required|string|max:255',
            'family_name'           => 'nullable|string|max:255',
            'given_name'            => 'nullable|string|max:255',
            // Patient.birthDate
            'dob'                   => 'nullable|date|before:today',
            'age'                   => 'nullable|integer|min:0|max:150',
            // Patient.gender — required binding, so the enum is not negotiable
            'gender'                => 'required|in:' . implode(',', array_keys(config('patients.gender'))),
            // Patient.identifier
            'phn'                   => "nullable|string|max:20|unique:patients,phn{$ignore}",
            'nic'                   => "nullable|string|max:20|unique:patients,nic{$ignore}",
            'passport_no'           => 'nullable|string|max:32',
            // Patient.telecom
            'mobile'                => "nullable|string|max:20|unique:patients,mobile{$ignore}",
            'phone_home'            => 'nullable|string|max:20',
            'email'                 => 'nullable|email|max:255',
            // Patient.address
            'address'               => 'required|string|max:1000',
            'address_city'          => 'nullable|string|max:255',
            'address_district'      => 'nullable|string|max:255',
            'address_postal_code'   => 'nullable|string|max:20',
            'address_country'       => 'nullable|string|size:2',
            // Patient.maritalStatus / communication
            'marital_status'        => 'nullable|in:' . implode(',', array_keys(config('patients.marital_status'))),
            'preferred_language'    => 'nullable|in:' . implode(',', array_keys(config('patients.languages'))),
            // Patient.contact
            'guardian_name'         => 'nullable|string|max:255',
            'guardian_relationship' => 'nullable|in:' . implode(',', array_keys(config('patients.guardian_relationship'))),
            'guardian_nic'          => 'nullable|string|max:20',
            'guardian_mobile'       => 'nullable|string|max:20',
        ];
    }

    /**
     * MySQL treats '' as a value, so an empty unique column collides with the
     * next empty one; only NULL repeats freely. Country is upper-cased because
     * FHIR Address.country is ISO 3166-1 alpha-2 and 'lk' is not that code.
     */
    private function normalise(array $data): array
    {
        foreach (['phn', 'nic', 'mobile', 'passport_no', 'phone_home', 'email',
                  'family_name', 'given_name', 'address_city', 'address_district',
                  'address_postal_code', 'marital_status', 'preferred_language',
                  'guardian_name', 'guardian_relationship', 'guardian_nic',
                  'guardian_mobile'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = ($data[$field] === '' || $data[$field] === null) ? null : $data[$field];
            }
        }

        if (! empty($data['address_country'])) {
            $data['address_country'] = strtoupper($data['address_country']);
        }

        return $data;
    }

    /** Only the registration columns, whatever else the request carried. */
    private function registrationData(array $data, ?Patient $patient = null): array
    {
        return array_intersect_key($data, $this->registrationRules($patient));
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/register  — show registration form
    // -----------------------------------------------------------------------
    public function create(UnitView $unitView)
    {
        $this->authorizeView($unitView);
        $unitView->load('unit.institution', 'viewTemplate');

        $pageTitle = $unitView->viewTemplate->name . ' — ' . $unitView->unit->name;
        return view('clinical.patients.register', compact('unitView', 'pageTitle'));
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/register  — validate, save patient, add to queue
    // -----------------------------------------------------------------------
    public function store(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);

        // Registration fields + the GMC's own attendance fields. The split is
        // the same one the form makes: the component owns the person, this page
        // owns the visit.
        $data = $request->validate($this->registrationRules() + [
            'category'         => 'required|in:opd,new_clinic_visit,recurrent_clinic_visit,urgent',
            'opd_number'       => 'nullable|string|max:20',
            'height'           => 'nullable|numeric|min:1|max:300',
            'weight'           => 'nullable|numeric|min:1|max:500',
            'bp_systolic'      => 'nullable|integer|min:0|max:300',
            'bp_diastolic'     => 'nullable|integer|min:0|max:300',
            'bp_recorded_at'   => 'nullable|date',
            'clinic_number'    => 'nullable|string|max:50',
        ]);

        // Server-side duplicate check
        $existingByNic    = $data['nic']    ? Patient::where('nic', $data['nic'])->first()       : null;
        $existingByMobile = $data['mobile'] ? Patient::where('mobile', $data['mobile'])->first() : null;
        $existing = $existingByNic ?? $existingByMobile;

        if ($existing) {
            $alreadyInQueue = $this->isAlreadyInQueue($existing->id, $unitView->unit_id);
            return back()
                ->withInput()
                ->with('duplicate_patient', $existing)
                ->with('duplicate_already_in_queue', $alreadyInQueue);
        }

        $data = $this->normalise($data);

        $patient = Patient::create($this->registrationData($data) + $this->provenance($unitView));
        $extras  = array_intersect_key($data, array_flip([
            'opd_number', 'height', 'weight', 'bp_systolic', 'bp_diastolic',
        ]));
        $visit = $this->addVisit($patient->id, $unitView->unit_id, $data['category'], $extras);

        if (!empty($data['bp_systolic']) && !empty($data['bp_diastolic'])) {
            BloodPressureReading::create([
                'visit_id'    => $visit->id,
                'systolic'    => $data['bp_systolic'],
                'diastolic'   => $data['bp_diastolic'],
                'recorded_at' => $data['bp_recorded_at'] ?? now(),
                'recorded_by' => Auth::id(),
            ]);
        }

        $ref = $patient->phn ?? $patient->name;
        return redirect()
            ->route('clinical.show', $unitView->id)
            ->with('success', 'Patient ' . $ref . ' registered and added to today\'s queue.');
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/add-to-queue/{patient}  — add existing patient to today queue
    // -----------------------------------------------------------------------
    public function addToQueue(Request $request, UnitView $unitView, Patient $patient)
    {
        $this->authorizeView($unitView);

        $validated = $request->validate([
            'category'       => 'required|in:opd,new_clinic_visit,recurrent_clinic_visit,urgent',
            'opd_number'     => 'nullable|string|max:20',
            'height'         => 'nullable|numeric|min:1|max:300',
            'weight'         => 'nullable|numeric|min:1|max:500',
            'bp_systolic'    => 'nullable|integer|min:0|max:300',
            'bp_diastolic'   => 'nullable|integer|min:0|max:300',
            'bp_recorded_at' => 'nullable|date',
            'clinic_number'  => 'nullable|string|max:50',
        ]);

        if ($this->isAlreadyInQueue($patient->id, $unitView->unit_id)) {
            if ($request->ajax()) {
                return response()->json(['status' => 'already_in_queue']);
            }
            return redirect()
                ->route('clinical.show', $unitView->id)
                ->with('info', $patient->name . ' is already in today\'s queue.');
        }

        $extras = array_intersect_key($validated, array_flip([
            'opd_number', 'height', 'weight', 'bp_systolic', 'bp_diastolic',
        ]));
        $visit = $this->addVisit($patient->id, $unitView->unit_id, $validated['category'], $extras);

        if (!empty($validated['bp_systolic']) && !empty($validated['bp_diastolic'])) {
            BloodPressureReading::create([
                'visit_id'    => $visit->id,
                'systolic'    => $validated['bp_systolic'],
                'diastolic'   => $validated['bp_diastolic'],
                'recorded_at' => $validated['bp_recorded_at'] ?? now(),
                'recorded_by' => Auth::id(),
            ]);
        }

        if ($request->ajax()) {
            return response()->json(['status' => 'ok']);
        }
        return redirect()
            ->route('clinical.show', $unitView->id)
            ->with('success', $patient->name . ' added to today\'s queue.');
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/check-duplicate  — AJAX duplicate lookup
    // Accepts optional exclude_id to skip the current patient (used on edit)
    // -----------------------------------------------------------------------
    public function checkDuplicate(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $nic       = $request->input('nic');
        $mobile    = $request->input('mobile');
        $excludeId = (int) $request->input('exclude_id', 0);

        $patient = null;
        if ($nic) {
            $patient = Patient::where('nic', $nic)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->first();
        }
        if (!$patient && $mobile) {
            $patient = Patient::where('mobile', $mobile)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->first();
        }

        if (!$patient) {
            return response()->json(['found' => false]);
        }

        $alreadyInQueue = $this->isAlreadyInQueue($patient->id, $unitView->unit_id);

        return response()->json([
            'found'            => true,
            'already_in_queue' => $alreadyInQueue,
            'patient'          => [
                'id'     => $patient->id,
                'name'   => $patient->name,
                'phn'    => $patient->phn,
                'nic'    => $patient->nic,
                'mobile' => $patient->mobile,
                'gender' => $patient->gender,
                'age'    => $patient->computed_age,
            ],
        ]);
    }

    // =======================================================================
    // Pure registration — a person, with no attendance
    // =======================================================================
    //
    // Registering someone and admitting them are different acts, and only the
    // GMC's OPD desk does both at once. A pharmacy registering a walk-in, a
    // surgical register enrolling a case, an office unit adding a name to the
    // roll: all of them need a patient to exist without inventing a visit for
    // them. That is what this page is, and why any module can link to it.
    //
    // The record is scoped to the calling view's unit and institution, which is
    // what FHIR Patient.managingOrganization names.

    /**
     * GET /{unitView}/patients/new
     *
     * `return` carries the caller's URL through the round trip, so a module
     * sends the clerk here and gets them back where they were. It is validated
     * as an in-app path on the way out, never redirected to blind.
     */
    public function createPatientOnly(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);
        $unitView->load('unit.institution', 'viewTemplate');

        return view('clinical.patients.new', [
            'unitView'  => $unitView,
            'returnTo'  => $this->safeReturnUrl($request->query('return')),
            'pageTitle' => 'Register Patient — ' . $unitView->unit->name,
        ]);
    }

    /**
     * POST /{unitView}/patients
     *
     * Creates the registration record and nothing else — no visit, no queue
     * entry. A duplicate NIC or mobile stops the write and offers the existing
     * patient instead, because a second row for the same person is the one
     * outcome that cannot be undone by editing.
     */
    public function storePatientOnly(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $data     = $this->normalise($request->validate($this->registrationRules()));
        $returnTo = $this->safeReturnUrl($request->input('return'));

        $existing = ($data['nic']    ? Patient::where('nic', $data['nic'])->first()       : null)
            ?? ($data['mobile'] ? Patient::where('mobile', $data['mobile'])->first() : null);

        if ($existing) {
            return back()
                ->withInput()
                ->with('duplicate_patient', $existing)
                ->with('duplicate_already_in_queue', $this->isAlreadyInQueue($existing->id, $unitView->unit_id));
        }

        $patient = Patient::create($this->registrationData($data) + $this->provenance($unitView));

        $ref = $patient->phn ?? $patient->name;

        return redirect()
            ->to($returnTo ?? route('clinical.show', $unitView->id))
            ->with('success', "Patient {$ref} registered.")
            ->with('registered_patient_id', $patient->id);
    }

    /**
     * FHIR Patient.managingOrganization plus who entered the record.
     * Set once at creation and never rewritten — a later edit from another unit
     * corrects the details, it does not move where the patient was registered.
     */
    private function provenance(UnitView $unitView): array
    {
        return [
            'institution_id'     => $unitView->unit->institution_id,
            'registered_unit_id' => $unitView->unit_id,
            'registered_by'      => Auth::id(),
            'registered_at'      => now(),
        ];
    }

    /**
     * A `return` parameter is attacker-controllable, so only an in-app path is
     * ever honoured — an absolute URL to another host would turn this page into
     * an open redirect wearing the hospital's domain.
     */
    private function safeReturnUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        // Must be a site-relative path: one leading slash, no scheme, no host.
        if (! preg_match('#^/(?!/)[^\\\\]*$#', $url)) {
            return null;
        }

        return url($url);
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/patients/{patient}/edit  — show edit form
    // -----------------------------------------------------------------------
    public function edit(UnitView $unitView, Patient $patient)
    {
        $this->authorizeView($unitView);
        $unitView->load('unit.institution', 'viewTemplate');

        $pageTitle = 'Edit Patient — ' . $unitView->unit->name;
        return view('clinical.patients.edit', compact('unitView', 'patient', 'pageTitle'));
    }

    // -----------------------------------------------------------------------
    // PATCH /{unitView}/patients/{patient}  — save edits
    // -----------------------------------------------------------------------
    public function update(Request $request, UnitView $unitView, Patient $patient)
    {
        $this->authorizeView($unitView);

        $data = $this->normalise($request->validate($this->registrationRules($patient)));

        $patient->update($this->registrationData($data, $patient));

        return redirect()
            ->route('clinical.show', $unitView->id)
            ->with('success', 'Patient details updated successfully.');
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/patients  — AJAX patient history list (partial HTML)
    // -----------------------------------------------------------------------
    public function patientList(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $unitId = $unitView->unit_id;
        $search = $request->input('search');
        $date   = $request->input('date');
        $month  = $request->input('month');
        $year   = $request->input('year');

        // Latest visit per patient in this unit
        $subQuery = ClinicVisit::select('patient_id', DB::raw('MAX(id) as last_visit_id'))
            ->where('unit_id', $unitId)
            ->groupBy('patient_id');

        $query = ClinicVisit::query()
            ->joinSub($subQuery, 'lv', 'clinic_visits.id', '=', 'lv.last_visit_id')
            ->with('patient')
            ->where('clinic_visits.unit_id', $unitId)
            ->orderByDesc('clinic_visits.visit_date')
            ->orderByDesc('clinic_visits.visit_number');

        if ($search) {
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nic', 'like', "%{$search}%")
                  ->orWhere('phn', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        if ($date) {
            $query->whereDate('clinic_visits.visit_date', $date);
        } elseif ($month && $year) {
            $query->whereMonth('clinic_visits.visit_date', $month)
                  ->whereYear('clinic_visits.visit_date', $year);
        } elseif ($year) {
            $query->whereYear('clinic_visits.visit_date', $year);
        } elseif ($month) {
            $query->whereMonth('clinic_visits.visit_date', $month);
        }

        $visits = $query->paginate(20);

        // Determine which patients are already in the current queue session
        $today   = now()->toDateString();
        $session = $this->currentSession($unitId);
        $inQueueToday = ClinicVisit::where('unit_id', $unitId)
            ->where('visit_date', $today)
            ->where('queue_session', $session)
            ->whereIn('status', ['waiting', 'in_progress'])
            ->pluck('patient_id')
            ->toArray();

        // Most recent clinic number per patient in this unit (for pre-filling the modal)
        $patientIds   = $visits->pluck('patient_id')->toArray();
        $clinicNumbers = ClinicVisit::whereIn('patient_id', $patientIds)
            ->where('unit_id', $unitId)
            ->whereIn('category', ['new_clinic_visit', 'recurrent_clinic_visit'])
            ->whereNotNull('clinic_number')
            ->orderByDesc('visit_date')
            ->get()
            ->groupBy('patient_id')
            ->map(fn ($g) => $g->first()->clinic_number);

        // Patients who have already had a new_clinic_visit in this unit (hide that option in queue modal)
        $hasClinicVisit = ClinicVisit::whereIn('patient_id', $patientIds)
            ->where('unit_id', $unitId)
            ->where('category', 'new_clinic_visit')
            ->pluck('patient_id')
            ->unique()
            ->toArray();

        return view('clinical.patients._visit_list', compact('visits', 'unitView', 'inQueueToday', 'clinicNumbers', 'hasClinicVisit'));
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/today-queue  — AJAX today's queue (partial HTML)
    // -----------------------------------------------------------------------
    public function todayQueue(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $today   = now()->toDateString();
        $session = $this->currentSession($unitView->unit_id);

        $grouped = ClinicVisit::with('patient')
            ->where('unit_id', $unitView->unit_id)
            ->where('visit_date', $today)
            ->where('queue_session', $session)
            ->whereIn('status', ['waiting', 'in_progress'])
            ->orderBy('visit_number')
            ->get()
            ->groupBy('category');

        return view('clinical.patients._queue', compact('grouped', 'unitView'));
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/gmc-queue  — AJAX GMC 4-tab queue partial
    // -----------------------------------------------------------------------
    public function gmcQueue(UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $today   = now()->toDateString();
        $session = $this->currentSession($unitView->unit_id);

        $grouped = ClinicVisit::with('patient')
            ->where('unit_id', $unitView->unit_id)
            ->where('visit_date', $today)
            ->where('queue_session', $session)
            ->whereIn('status', ['waiting', 'in_progress'])
            ->orderBy('visit_number')
            ->get()
            ->groupBy('category');

        return view('clinical.gmc._queue', compact('grouped', 'unitView'));
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/queue/{visit}/remove  — cancel a waiting visit
    // -----------------------------------------------------------------------
    public function removeFromQueue(UnitView $unitView, ClinicVisit $visit)
    {
        $this->authorizeView($unitView);
        abort_if($visit->unit_id !== $unitView->unit_id, 403);

        if ($visit->status === 'waiting') {
            $visit->update(['status' => 'cancelled']);
        }

        return response()->json(['status' => 'ok']);
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/queue/reset  — start a new queue session (numbers from 1)
    // -----------------------------------------------------------------------
    public function resetQueue(UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $today   = now()->toDateString();
        $session = $this->currentSession($unitView->unit_id);

        // Block if any patient is currently in consultation (any session today)
        $hasInProgress = ClinicVisit::where('unit_id', $unitView->unit_id)
            ->where('visit_date', $today)
            ->where('status', 'in_progress')
            ->exists();

        if ($hasInProgress) {
            return response()->json([
                'status'  => 'error',
                'message' => 'A patient is currently in consultation. Please end that visit before starting a new queue.',
            ], 409);
        }

        // Mark ALL of today's waiting visits as visited (all sessions),
        // so no patient is left with an orphaned 'waiting' status.
        ClinicVisit::where('unit_id', $unitView->unit_id)
            ->where('visit_date', $today)
            ->where('status', 'waiting')
            ->update(['status' => 'visited']);

        // Start new session — visit numbers will restart from 1 per category
        Unit::where('id', $unitView->unit_id)->update([
            'current_queue_session' => DB::raw('current_queue_session + 1'),
            'queue_started_at'      => now(),
        ]);

        return response()->json(['status' => 'ok']);
    }

    // -----------------------------------------------------------------------
    // Private helpers
    // -----------------------------------------------------------------------

    private function currentSession(int $unitId): int
    {
        return (int) Unit::where('id', $unitId)->value('current_queue_session') ?: 1;
    }

    private function isAlreadyInQueue(int $patientId, int $unitId): bool
    {
        $session = $this->currentSession($unitId);

        return ClinicVisit::where('patient_id', $patientId)
            ->where('unit_id', $unitId)
            ->where('visit_date', now()->toDateString())
            ->where('queue_session', $session)
            ->whereIn('status', ['waiting', 'in_progress'])
            ->exists();
    }

    private function addVisit(int $patientId, int $unitId, string $category, array $extras = []): ClinicVisit
    {
        $today   = now()->toDateString();
        $session = $this->currentSession($unitId);

        // Build institution code path outside the transaction (avoids nested lock issues)
        $unit       = Unit::with('institution')->find($unitId);
        $codePath   = $unit->institution ? $unit->institution->codePath() : [];
        $unitNumber = $unit->unit_number;

        return DB::transaction(function () use ($patientId, $unitId, $today, $category, $session, $extras, $codePath, $unitNumber) {
            // Lock all today's visits for this unit once — derive both counters from the same set
            $existing = ClinicVisit::where('unit_id', $unitId)
                ->where('visit_date', $today)
                ->lockForUpdate()
                ->get(['id', 'category', 'visit_number', 'queue_session']);

            $maxNum = $existing
                ->where('category', $category)
                ->where('queue_session', $session)
                ->max('visit_number') ?? 0;

            // Auto-increment across all categories for this unit+date (daily sequence)
            $dailySeq = $existing->count() + 1;

            $categoryCode = [
                'opd'                    => '1',
                'new_clinic_visit'       => '2',
                'recurrent_clinic_visit' => '3',
                'urgent'                 => '4',
            ][$category] ?? '0';

            $d         = Carbon::parse($today);
            $segments  = array_merge(
                $codePath,
                [$d->format('d'), $d->format('m'), $d->format('y')]
            );
            if ($unitNumber !== null && $unitNumber !== '') {
                $segments[] = $unitNumber;
            }
            $segments[] = $categoryCode;
            $segments[] = str_pad($dailySeq, 3, '0', STR_PAD_LEFT);
            $visitRef   = implode('/', $segments);

            return ClinicVisit::create([
                'patient_id'    => $patientId,
                'unit_id'       => $unitId,
                'visit_date'    => $today,
                'visit_number'  => $maxNum + 1,
                'queue_session' => $session,
                'category'      => $category,
                'status'        => 'waiting',
                'registered_by' => Auth::id(),
                'opd_number'    => $extras['opd_number']  ?? null,
                'height'        => $extras['height']       ?? null,
                'weight'        => $extras['weight']       ?? null,
                'bp_systolic'   => $extras['bp_systolic']  ?? null,
                'bp_diastolic'  => $extras['bp_diastolic'] ?? null,
                'clinic_number' => $visitRef,
            ]);
        });
    }
}

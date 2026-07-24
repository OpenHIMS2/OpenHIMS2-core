<?php

namespace App\Http\Controllers\Fhir;

use App\Http\Controllers\Controller;
use App\Models\BloodPressureReading;
use App\Models\ClinicVisit;
use App\Models\DrugName;
use App\Models\Institution;
use App\Models\Investigation;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\VisitDrug;
use App\Support\Fhir\Bundle;
use App\Support\Fhir\Mapper;
use App\Support\Fhir\OperationOutcome;
use Illuminate\Http\Request;

/**
 * The FHIR R4 read API other hospital systems integrate against.
 *
 * Read-only by design: this exposes what OpenHIMS knows, it does not accept
 * clinical records from outside. Writing would need patient matching and merge
 * rules that do not exist yet, and a half-built write path is worse than none.
 */
class FhirController extends Controller
{
    /** Hard ceiling on page size, so one caller cannot ask for the whole database. */
    private const MAX_COUNT     = 200;
    private const DEFAULT_COUNT = 50;

    public function __construct(private Mapper $mapper)
    {
    }

    // ── Capability statement ─────────────────────────────────────────────────

    /**
     * GET /fhir/metadata — what this server supports. Unauthenticated, because a
     * client must be able to discover the server before it holds a key, and this
     * discloses no patient data.
     */
    public function metadata()
    {
        // Module-provided resources (Procedure, ...) are advertised only while
        // their module is enabled — the CapabilityStatement must not promise
        // endpoints that would 404.
        $resources = collect(config('fhir.resources'))
            ->filter(fn (array $r, string $type) => empty($r['module']) || $this->moduleResource($type) !== null)
            ->map(fn (array $r, string $type) => [
            'type'              => $type,
            'interaction'       => [['code' => 'read'], ['code' => 'search-type']],
            'searchParam'       => collect($r['search'] ?? [])->map(fn ($t, $n) => [
                'name' => $n, 'type' => $t,
            ])->values()->all(),
        ])->values()->all();

        return response()->json([
            'resourceType' => 'CapabilityStatement',
            'status'       => 'active',
            'date'         => now()->toDateString(),
            'publisher'    => config('app.name'),
            'kind'         => 'instance',
            'software'     => [
                'name'    => 'OpenHIMS2',
                'version' => config('fhir.version'),
            ],
            'implementation' => [
                'description' => 'OpenHIMS2 FHIR R4 API',
                'url'         => url('/fhir'),
            ],
            'fhirVersion' => '4.0.1',
            'format'      => ['application/fhir+json'],
            'rest'        => [[
                'mode'     => 'server',
                'security' => [
                    'description' => 'API key, sent as "Authorization: Bearer <key>" or "X-API-Key: <key>".',
                ],
                'resource' => $resources,
            ]],
        ], 200, ['Content-Type' => 'application/fhir+json']);
    }

    // ── Patient ──────────────────────────────────────────────────────────────

    public function patients(Request $request)
    {
        $query = Patient::query();

        // FHIR search parameters. `identifier` matches either handle the patient
        // is known by, because a caller does not necessarily know which it holds.
        if ($name = $request->query('name')) {
            $query->where('name', 'like', '%' . $this->escape($name) . '%');
        }

        if ($identifier = $request->query('identifier')) {
            $query->where(fn ($q) => $q->where('nic', $identifier)->orWhere('phn', $identifier));
        }

        if ($gender = $request->query('gender')) {
            $query->where('gender', 'like', $gender . '%');
        }

        if ($birthdate = $request->query('birthdate')) {
            $query->whereDate('dob', $birthdate);
        }

        return $this->bundle($request, $query->orderBy('id'), fn (Patient $p) => $this->mapper->patient($p));
    }

    public function patient(string $id)
    {
        $patient = Patient::find($id);

        return $patient
            ? $this->resource($this->mapper->patient($patient))
            : OperationOutcome::notFound('Patient', $id);
    }

    /**
     * GET /fhir/Patient/{id}/$everything — the whole record in one Bundle.
     *
     * This is the call an integrating system actually wants: without it, pulling
     * one patient's history means a search against six endpoints.
     */
    public function patientEverything(string $id)
    {
        $patient = Patient::find($id);

        if (! $patient) {
            return OperationOutcome::notFound('Patient', $id);
        }

        $resources = [$this->mapper->patient($patient)];

        foreach (PatientAllergy::where('patient_id', $id)->get() as $allergy) {
            $resources[] = $this->mapper->allergyIntolerance($allergy);
        }

        $visits = ClinicVisit::with(['note', 'drugs', 'investigations'])
            ->where('patient_id', $id)
            ->orderBy('visit_date')
            ->get();

        foreach ($visits as $visit) {
            $resources[] = $this->mapper->encounter($visit);
            $resources   = array_merge(
                $resources,
                $this->mapper->conditionsForVisit($visit),
                $this->mapper->visitVitals($visit),
            );

            foreach ($visit->investigations as $inv) {
                $resources[] = $this->mapper->investigation($inv);
            }

            foreach ($visit->drugs as $drug) {
                $resources[] = $this->mapper->medicationRequest($drug);
            }
        }

        foreach (BloodPressureReading::with('visit')->whereIn('visit_id', $visits->pluck('id'))->get() as $bp) {
            $resources[] = $this->mapper->bloodPressure($bp);
        }

        // Module-provided resources contribute their part of the record too —
        // procedures from the ORTHO register, when that module is enabled.
        foreach (array_keys(config('modules.runtime.fhir_resources', [])) as $type) {
            $mapper = $this->moduleResource($type);

            if ($mapper && method_exists($mapper, 'forPatient')) {
                $resources = array_merge($resources, $mapper->forPatient($id));
            }
        }

        return Bundle::collection($resources);
    }

    // ── Encounter ────────────────────────────────────────────────────────────

    public function encounters(Request $request)
    {
        $query = ClinicVisit::query();

        if ($patient = $this->patientParam($request)) {
            $query->where('patient_id', $patient);
        }

        if ($date = $request->query('date')) {
            $query->whereDate('visit_date', $date);
        }

        return $this->bundle($request, $query->orderBy('id'), fn (ClinicVisit $v) => $this->mapper->encounter($v));
    }

    public function encounter(string $id)
    {
        $visit = ClinicVisit::find($id);

        return $visit
            ? $this->resource($this->mapper->encounter($visit))
            : OperationOutcome::notFound('Encounter', $id);
    }

    // ── Condition ────────────────────────────────────────────────────────────

    /**
     * Conditions are derived from visit notes rather than stored as rows, so this
     * is not a database query with an offset — it builds the list per visit. The
     * `patient` parameter is therefore required: without it this would have to
     * walk every note in the system.
     */
    public function conditions(Request $request)
    {
        if (! $patient = $this->patientParam($request)) {
            return OperationOutcome::error(400, 'required',
                'Condition search requires a "patient" parameter — conditions are derived from visit notes, not stored as standalone records.');
        }

        $conditions = [];

        foreach (ClinicVisit::with('note')->where('patient_id', $patient)->orderBy('id')->get() as $visit) {
            $conditions = array_merge($conditions, $this->mapper->conditionsForVisit($visit));
        }

        return Bundle::collection($conditions);
    }

    // ── Observation ──────────────────────────────────────────────────────────

    public function observations(Request $request)
    {
        if (! $patient = $this->patientParam($request)) {
            return OperationOutcome::error(400, 'required', 'Observation search requires a "patient" parameter.');
        }

        $visits = ClinicVisit::where('patient_id', $patient)->orderBy('id')->get();
        $ids    = $visits->pluck('id');

        $observations = [];

        foreach ($visits as $visit) {
            $observations = array_merge($observations, $this->mapper->visitVitals($visit));
        }

        foreach (BloodPressureReading::with('visit')->whereIn('visit_id', $ids)->get() as $bp) {
            $observations[] = $this->mapper->bloodPressure($bp);
        }

        foreach (Investigation::with('visit')->whereIn('visit_id', $ids)->get() as $inv) {
            $observations[] = $this->mapper->investigation($inv);
        }

        return Bundle::collection($observations);
    }

    // ── MedicationRequest ────────────────────────────────────────────────────

    public function medicationRequests(Request $request)
    {
        $query = VisitDrug::with('visit');

        if ($patient = $this->patientParam($request)) {
            $query->whereHas('visit', fn ($q) => $q->where('patient_id', $patient));
        }

        return $this->bundle($request, $query->orderBy('id'), fn (VisitDrug $d) => $this->mapper->medicationRequest($d));
    }

    public function medicationRequest(string $id)
    {
        $drug = VisitDrug::with('visit')->find($id);

        return $drug
            ? $this->resource($this->mapper->medicationRequest($drug))
            : OperationOutcome::notFound('MedicationRequest', $id);
    }

    // ── AllergyIntolerance ───────────────────────────────────────────────────

    public function allergies(Request $request)
    {
        $query = PatientAllergy::query();

        if ($patient = $this->patientParam($request)) {
            $query->where('patient_id', $patient);
        }

        return $this->bundle($request, $query->orderBy('id'), fn (PatientAllergy $a) => $this->mapper->allergyIntolerance($a));
    }

    // ── Procedure (provided by the ORTHO module) ─────────────────────────────

    public function procedures(Request $request)
    {
        $mapper = $this->moduleResource('Procedure');

        return $mapper
            ? $mapper->search($request)
            : OperationOutcome::error(404, 'not-supported',
                'Procedure is not supported on this server — the module providing it is not installed or is disabled.');
    }

    public function procedure(string $id)
    {
        $mapper = $this->moduleResource('Procedure');

        return $mapper
            ? $mapper->read($id)
            : OperationOutcome::error(404, 'not-supported',
                'Procedure is not supported on this server — the module providing it is not installed or is disabled.');
    }

    // ── Organization ─────────────────────────────────────────────────────────

    public function organizations(Request $request)
    {
        $query = Institution::query();

        if ($name = $request->query('name')) {
            $query->where('name', 'like', '%' . $this->escape($name) . '%');
        }

        return $this->bundle($request, $query->orderBy('id'), fn (Institution $i) => $this->mapper->organization($i));
    }

    public function organization(string $id)
    {
        $institution = Institution::find($id);

        return $institution
            ? $this->resource($this->mapper->organization($institution))
            : OperationOutcome::notFound('Organization', $id);
    }

    // ── Medication (drug dictionary) ─────────────────────────────────────────

    public function medications(Request $request)
    {
        $query = DrugName::with('mappings');

        if ($code = $request->query('code')) {
            // Reverse lookup: "which of your drugs is RxNorm 6809?" — the reason
            // the mapping table is indexed on (system, code).
            $query->whereHas('mappings', fn ($q) => $q->where('code', $code));
        }

        return $this->bundle($request, $query->orderBy('name'), fn (DrugName $d) => $this->mapper->medication($d));
    }

    // ── Shared plumbing ──────────────────────────────────────────────────────

    /** The mapper a module registered for a FHIR resource type, or null. */
    private function moduleResource(string $type): ?object
    {
        $entry = config("modules.runtime.fhir_resources.{$type}");

        return $entry ? app($entry['mapper']) : null;
    }

    /** Accepts both `patient=5` and FHIR's reference form `patient=Patient/5`. */
    private function patientParam(Request $request): ?string
    {
        $value = $request->query('patient') ?? $request->query('subject');

        return $value ? str_replace('Patient/', '', $value) : null;
    }

    private function bundle(Request $request, $query, callable $toFhir)
    {
        $count = min((int) $request->query('_count', self::DEFAULT_COUNT), self::MAX_COUNT);
        $count = max($count, 1);

        $page = $query->paginate($count)->withQueryString();

        return Bundle::searchset($page, $toFhir, $request->fullUrl());
    }

    private function resource(array $resource)
    {
        return response()->json($resource, 200, ['Content-Type' => 'application/fhir+json']);
    }

    private function escape(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}

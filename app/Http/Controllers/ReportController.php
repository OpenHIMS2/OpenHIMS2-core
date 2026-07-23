<?php

namespace App\Http\Controllers;

use App\Models\ClinicVisit;
use App\Models\Institution;
use App\Models\Patient;
use App\Models\SurgeryCase;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user  = Auth::user();
        $units = $this->availableUnits($user);

        $unit = $this->findUnit($units, $request->input('unit_id'));

        // Only one unit to pick from — asking would be pointless.
        if (!$unit && $units->count() === 1) {
            $unit = $units->first();
        }

        return view('reports.index', [
            'pageTitle'   => 'Reports',
            'institution' => $user->institution,
            'units'       => $units,
            'unit'        => $unit,
        ]);
    }

    /**
     * The units a user may report on: the ones assigned to them. An admin holds no
     * unit assignments, so they fall back to every unit in their institution.
     */
    private function availableUnits(User $user): Collection
    {
        $units = $user->units()->with('institution', 'unitTemplate')->orderBy('name')->get();

        if ($units->isEmpty() && $user->isAdmin() && $user->institution_id) {
            $units = Unit::with('institution', 'unitTemplate')
                ->where('institution_id', $user->institution_id)
                ->orderBy('name')
                ->get();
        }

        return $units;
    }

    private function findUnit(Collection $units, $unitId): ?Unit
    {
        return $unitId ? $units->firstWhere('id', (int) $unitId) : null;
    }

    /**
     * Resolve the unit a report was requested for, refusing units the user is not
     * assigned to — the unit id arrives from the browser and cannot be trusted.
     */
    private function requireUnit(Request $request): Unit
    {
        $unit = $this->findUnit(
            $this->availableUnits(Auth::user()),
            $request->input('unit_id')
        );

        abort_if(!$unit, 403, 'You are not assigned to this unit.');

        return $unit;
    }

    // ── AJAX: search patients ───────────────────────────────────────────────
    public function patientSearch(Request $request)
    {
        $q = trim($request->input('q', ''));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $patients = Patient::where(function ($query) use ($q) {
            $query->where('name',   'like', "%{$q}%")
                  ->orWhere('phn',    'like', "%{$q}%")
                  ->orWhere('nic',    'like', "%{$q}%")
                  ->orWhere('mobile', 'like', "%{$q}%");
        })
        ->limit(10)
        ->get();

        return response()->json($patients->map(fn($p) => [
            'id'     => $p->id,
            'name'   => $p->name,
            'phn'    => $p->phn   ?? '—',
            'nic'    => $p->nic   ?? '—',
            'age'    => $p->computed_age ?? $p->age ?? '—',
            'gender' => ucfirst($p->gender ?? ''),
        ]));
    }

    // ── AJAX: get patient data for letter ───────────────────────────────────
    public function letterData(Patient $patient)
    {
        $patient->load(['visits.note']);

        // Collect unique past medical history items with earliest year
        $conditions = [];
        foreach ($patient->visits as $visit) {
            $year = date('Y', strtotime($visit->visit_date));
            if ($visit->note && !empty($visit->note->past_medical_history)) {
                foreach ($visit->note->past_medical_history as $condition) {
                    if ($condition && (!isset($conditions[$condition]) || $conditions[$condition] > (int)$year)) {
                        $conditions[$condition] = (int)$year;
                    }
                }
            }
        }
        asort($conditions);

        $conditionList = [];
        foreach ($conditions as $condition => $year) {
            $conditionList[] = ['condition' => $condition, 'year' => $year];
        }

        return response()->json([
            'id'         => $patient->id,
            'name'       => $patient->name,
            'age'        => $patient->computed_age ?? $patient->age ?? '',
            'gender'     => ucfirst($patient->gender ?? ''),
            'address'    => $patient->address  ?? '',
            'mobile'     => $patient->mobile   ?? '',
            'phn'        => $patient->phn      ?? '',
            'nic'        => $patient->nic      ?? '',
            'conditions' => $conditionList,
        ]);
    }

    // ── Print: Clinic Confirmation Letter ───────────────────────────────────
    public function clinicConfirmationLetter(Request $request)
    {
        $doctor      = Auth::user();
        $unit        = $this->requireUnit($request);
        $institution = $unit->institution ?? $doctor->institution;

        // Collect conditions from POST (dynamic list)
        $conditions = [];
        $condNames  = $request->input('condition_name', []);
        $condYears  = $request->input('condition_year', []);
        foreach ($condNames as $i => $name) {
            if (trim($name)) {
                $conditions[] = [
                    'condition' => trim($name),
                    'year'      => $condYears[$i] ?? '',
                ];
            }
        }

        $patientData = [
            'name'    => $request->input('patient_name', ''),
            'age'     => $request->input('patient_age', ''),
            'gender'  => $request->input('patient_gender', ''),
            'address' => $request->input('patient_address', ''),
            'mobile'  => $request->input('patient_mobile', ''),
            'phn'     => $request->input('patient_phn', ''),
            'nic'     => $request->input('patient_nic', ''),
        ];

        return view('reports.prints.clinic-confirmation-letter', [
            'institution' => $institution,
            'unit'        => $unit,
            'doctor'      => $doctor,
            'patientData' => $patientData,
            'conditions'  => $conditions,
            'printDate'   => now()->format('d F Y'),
        ]);
    }

    // ── Print: Monthly Clinic Report ────────────────────────────────────────
    public function monthlyClinic(Request $request)
    {
        $month = (int) $request->input('month', now()->month);
        $year  = (int) $request->input('year',  now()->year);

        $unit        = $this->requireUnit($request);
        $institution = $unit->institution ?? Auth::user()->institution;

        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate   = date('Y-m-t', strtotime($startDate));
        $monthName = date('F', strtotime($startDate));
        $daysInMonth = (int) date('t', strtotime($startDate));

        $visits = ClinicVisit::with('patient')
            ->where('unit_id', $unit->id)
            ->whereBetween('visit_date', [$startDate, $endDate])
            ->whereNotIn('status', ['cancelled'])
            ->get();

        // Daily breakdown
        $dailyData = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateKey    = sprintf('%04d-%02d-%02d', $year, $month, $d);
            $dayVisits  = $visits->where('visit_date', $dateKey);
            $dailyData[] = [
                'day'    => $d,
                'date'   => $dateKey,
                'opd'    => $dayVisits->where('category', 'opd')->count(),
                'clinic' => $dayVisits->where('category', 'clinic')->count(),
                'other'  => $dayVisits->whereNotIn('category', ['opd', 'clinic'])->count(),
                'total'  => $dayVisits->count(),
            ];
        }

        // Category totals
        $totalVisits  = $visits->count();
        $totalOpd     = $visits->where('category', 'opd')->count();
        $totalClinic  = $visits->where('category', 'clinic')->count();
        $totalOther   = $visits->whereNotIn('category', ['opd', 'clinic'])->count();

        // Unique patients
        $uniquePatients = $visits->pluck('patient_id')->unique()->count();

        // Peak day
        $peakDay = collect($dailyData)->sortByDesc('total')->first();

        return view('reports.prints.monthly-clinic-report', [
            'institution'    => $institution,
            'unit'           => $unit,
            'month'          => $month,
            'year'           => $year,
            'monthName'      => $monthName,
            'startDate'      => $startDate,
            'endDate'        => $endDate,
            'daysInMonth'    => $daysInMonth,
            'dailyData'      => $dailyData,
            'totalVisits'    => $totalVisits,
            'totalOpd'       => $totalOpd,
            'totalClinic'    => $totalClinic,
            'totalOther'     => $totalOther,
            'uniquePatients' => $uniquePatients,
            'peakDay'        => $peakDay,
            'printDate'      => now()->format('d F Y'),
        ]);
    }

    // ── Print: Monthly Arthroplasty Register Report (ORTHO units only) ───────
    public function monthlyOrtho(Request $request)
    {
        $month = (int) $request->input('month', now()->month);
        $year  = (int) $request->input('year',  now()->year);

        $unit = $this->requireUnit($request);

        // This report is meaningless outside a surgery-register unit.
        abort_unless(optional($unit->unitTemplate)->code === 'ORTHO', 404,
            'This report is only available for orthopaedic register units.');

        $doctor      = Auth::user();
        $institution = $unit->institution ?? $doctor->institution;

        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd   = (clone $monthStart)->endOfMonth();
        $monthName  = $monthStart->format('F');

        // The whole register for this unit, as one plain list — ordered by
        // procedure type then registration sequence, the way a register book
        // is kept. Cases registered after the reporting month are excluded so
        // the sheet reflects the register as it stood at month end.
        $cases = SurgeryCase::with(['patient.allergies'])
            ->where('unit_id', $unit->id)
            ->get()
            ->filter(fn ($c) => !$c->created_at || $c->created_at->lte($monthEnd))
            ->sortBy([
                fn ($a, $b) => array_search($a->arthroplasty_type, SurgeryCase::TYPES)
                    <=> array_search($b->arthroplasty_type, SurgeryCase::TYPES),
                fn ($a, $b) => $a->reg_seq <=> $b->reg_seq,
            ])
            ->values();

        return view('reports.prints.monthly-ortho-report', [
            'institution' => $institution,
            'unit'        => $unit,
            'doctor'      => $doctor,
            'month'       => $month,
            'year'        => $year,
            'monthName'   => $monthName,
            'monthStart'  => $monthStart,
            'monthEnd'    => $monthEnd,
            'cases'       => $cases,
            'printDate'   => now()->format('d F Y'),
        ]);
    }
}

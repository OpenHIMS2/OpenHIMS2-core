<?php

namespace App\Modules\ORTHO\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Models\User;
use App\Modules\ORTHO\Models\SurgeryCase;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Monthly Arthroplasty Register Report — ships with the ORTHO module, so the
 * route and page exist only while the module is enabled. Unit resolution
 * mirrors the core ReportController: the unit id arrives from a form field
 * and must be re-checked against the user's own units.
 */
class OrthoReportController extends Controller
{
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

        return view('clinical.ortho.reports.monthly-ortho-report', [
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

    private function requireUnit(Request $request): Unit
    {
        $unit = $request->input('unit_id')
            ? $this->availableUnits(Auth::user())->firstWhere('id', (int) $request->input('unit_id'))
            : null;

        abort_if(!$unit, 403, 'You are not assigned to this unit.');

        return $unit;
    }
}

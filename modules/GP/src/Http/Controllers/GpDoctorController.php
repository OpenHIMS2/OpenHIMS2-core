<?php

namespace App\Modules\GP\Http\Controllers;

use App\Facades\ModuleApi;
use App\Http\Controllers\Controller;
use App\Models\UnitView;
use App\Modules\GP\Models\PharmacyRestockLog;
use App\Modules\GP\Models\PharmacyStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * MO oversight dashboard for the GP module. Stock/dispensing numbers come
 * from module tables; visit context comes from the core over the module API.
 */
class GpDoctorController extends Controller
{
    private function authorizeView(UnitView $unitView): void
    {
        if (!Auth::user()->views->contains('id', $unitView->id)) {
            abort(403);
        }
    }

    private function getInstId(UnitView $unitView): int
    {
        return $unitView->unit->institution_id;
    }

    /** All unit_view ids in this institution, from the core. */
    private function getPvIds(int $institutionId): array
    {
        $result = ModuleApi::callSoft('core', 'units.views-for-institution', [
            'institution_id' => $institutionId,
        ]);

        return $result['view_ids'] ?? [];
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/gp-doctor/summary
    // -----------------------------------------------------------------------
    public function summary(UnitView $unitView)
    {
        $this->authorizeView($unitView);
        $instId = $this->getInstId($unitView);
        $pvIds  = $this->getPvIds($instId);
        $today  = now()->toDateString();

        $stockQ = PharmacyStock::whereIn('unit_view_id', $pvIds);

        $totalDrugs     = (clone $stockQ)->count();
        $totalRemaining = (clone $stockQ)->sum('remaining');
        $lowCount       = (clone $stockQ)->nearOutOfStock()->count();
        $oosCount       = (clone $stockQ)->outOfStock()->count();
        $expiringCount  = (clone $stockQ)->expiringSoon(30)->count();
        $expiredCount   = (clone $stockQ)->whereNotNull('expiry_date')
                             ->whereDate('expiry_date', '<', $today)->count();
        $okCount        = (clone $stockQ)
                             ->where('is_out_of_stock', false)
                             ->where('remaining', '>', 0)
                             ->whereColumn('remaining', '>', 'low_stock_threshold')
                             ->where(fn($q) => $q->whereNull('expiry_date')
                                 ->orWhereDate('expiry_date', '>=', $today))->count();

        $todayVisits    = ModuleApi::callSoft('core', 'visits.queue', [
            'institution_id' => $instId,
            'statuses'       => ['visited', 'dispensed'],
        ]);
        $visits         = collect($todayVisits['visits'] ?? []);
        $todayDispensed = $visits->where('status', 'dispensed')->count();
        $queuePending   = $visits->where('status', 'visited')->count();

        // Top 10 consumed drugs over the last 7 days — module tables only,
        // thanks to the denormalized drug_name.
        $topDrugs = DB::table('prescription_dispensings as pd')
            ->join('pharmacy_stock as ps', 'pd.stock_id', '=', 'ps.id')
            ->whereIn('ps.unit_view_id', $pvIds)
            ->where('pd.status', 'prescribed')
            ->whereDate('pd.dispensed_at', '>=', now()->subDays(6)->toDateString())
            ->groupBy('pd.drug_name')
            ->select('pd.drug_name', DB::raw('SUM(pd.quantity_dispensed) as total_qty'))
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        return response()->json([
            'total_drugs'     => $totalDrugs,
            'total_remaining' => $totalRemaining,
            'low_count'       => $lowCount,
            'oos_count'       => $oosCount,
            'expiring_count'  => $expiringCount,
            'expired_count'   => $expiredCount,
            'ok_count'        => $okCount,
            'today_dispensed' => $todayDispensed,
            'queue_pending'   => $queuePending,
            'top_drugs'       => $topDrugs,
        ]);
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/gp-doctor/stock?filter=all|low|oos|expiring
    // -----------------------------------------------------------------------
    public function stock(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);
        $pvIds  = $this->getPvIds($this->getInstId($unitView));
        $filter = $request->input('filter', 'all');

        $query = PharmacyStock::whereIn('unit_view_id', $pvIds)->orderBy('drug_name');
        match ($filter) {
            'expiring' => $query->expiringSoon(30),
            'low'      => $query->nearOutOfStock(),
            'oos'      => $query->outOfStock(),
            default    => null,
        };

        $stocks = $query->get()->map(fn($s) => [
            'drug_name'         => $s->drug_name,
            'initial_amount'    => $s->initial_amount,
            'remaining'         => $s->remaining,
            'expiry_display'    => $s->expiry_date?->format('d M Y'),
            'days_until_expiry' => $s->days_until_expiry,
            'stock_status'      => $s->stock_status,
            'notes'             => $s->notes,
        ]);

        return response()->json(compact('stocks'));
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/gp-doctor/dispensing?from=&to=
    // Module dispensing rows merged with core visit summaries (one batch call).
    // -----------------------------------------------------------------------
    public function dispensing(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);
        $pvIds = $this->getPvIds($this->getInstId($unitView));
        $from  = $request->input('from', now()->toDateString());
        $to    = $request->input('to',   now()->toDateString());

        $rows = DB::table('prescription_dispensings as pd')
            ->leftJoin('pharmacy_stock as ps', 'pd.stock_id', '=', 'ps.id')
            ->leftJoin('users as u', 'pd.dispensed_by', '=', 'u.id')
            ->where(fn ($q) => $q->whereIn('ps.unit_view_id', $pvIds)->orWhereNull('pd.stock_id'))
            ->whereRaw('DATE(pd.dispensed_at) BETWEEN ? AND ?', [$from, $to])
            ->select(
                'pd.visit_id',
                'pd.drug_name',
                'pd.quantity_dispensed',
                'pd.status',
                'pd.dispensed_at',
                DB::raw('COALESCE(u.name, "—") as pharmacist')
            )
            ->orderByDesc('pd.dispensed_at')
            ->limit(500)
            ->get();

        $summaries = ModuleApi::callSoft('core', 'visits.batch', [
            'ids' => $rows->pluck('visit_id')->unique()->values()->all(),
        ])['visits'] ?? [];

        $records = $rows->map(function ($r) use ($summaries) {
            $visit = $summaries[$r->visit_id] ?? [];

            return [
                'dispensed_at'       => \Carbon\Carbon::parse($r->dispensed_at)->format('d M Y H:i'),
                'visit_number'       => $visit['visit_number'] ?? '—',
                'category'           => $visit['category'] ?? '—',
                'patient_name'       => $visit['patient_name'] ?? '—',
                'drug_name'          => $r->drug_name,
                'quantity_dispensed' => $r->quantity_dispensed,
                'status'             => $r->status,
                'pharmacist'         => $r->pharmacist,
            ];
        });

        return response()->json(compact('records'));
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/gp-doctor/log?from=&to=
    // -----------------------------------------------------------------------
    public function log(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);
        $pvIds = $this->getPvIds($this->getInstId($unitView));
        $from  = $request->input('from', now()->toDateString());
        $to    = $request->input('to',   now()->toDateString());

        $consumption = DB::table('prescription_dispensings as pd')
            ->join('pharmacy_stock as ps', 'pd.stock_id', '=', 'ps.id')
            ->whereIn('ps.unit_view_id', $pvIds)
            ->where('pd.status', 'prescribed')
            ->whereRaw('DATE(pd.dispensed_at) BETWEEN ? AND ?', [$from, $to])
            ->groupBy(DB::raw('DATE(pd.dispensed_at)'), 'pd.drug_name')
            ->select(
                DB::raw('DATE(pd.dispensed_at) as date'),
                'pd.drug_name',
                DB::raw('SUM(pd.quantity_dispensed) as total_qty'),
                DB::raw('COUNT(*) as patient_count')
            )
            ->orderByDesc('date')
            ->orderBy('pd.drug_name')
            ->get();

        $restock = PharmacyRestockLog::whereIn('unit_view_id', $pvIds)
            ->whereRaw('DATE(created_at) BETWEEN ? AND ?', [$from, $to])
            ->with('performer:id,name')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($r) => [
                'drug_name'    => $r->drug_name,
                'action'       => $r->action,
                'amount'       => $r->amount,
                'expiry_date'  => $r->expiry_date?->format('d M Y'),
                'notes'        => $r->notes,
                'performed_by' => $r->performer?->name ?? '—',
                'date'         => $r->created_at->format('d M Y H:i'),
            ]);

        $expired = PharmacyStock::whereIn('unit_view_id', $pvIds)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->orderBy('expiry_date')
            ->get()
            ->map(fn($s) => [
                'drug_name'   => $s->drug_name,
                'expiry_date' => $s->expiry_date->format('d M Y'),
                'remaining'   => $s->remaining,
            ]);

        return response()->json(compact('consumption', 'restock', 'expired'));
    }
}

<?php

namespace App\Modules\GP\Http\Controllers;

use App\Facades\ModuleApi;
use App\Http\Controllers\Controller;
use App\Models\UnitView;
use App\Modules\GP\Models\PharmacyRestockLog;
use App\Modules\GP\Models\PharmacyStock;
use App\Modules\GP\Models\PrescriptionDispensing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * GP module controller. All clinical data (visits, prescriptions, patients)
 * comes from the GMC core over the module API — this module's own database
 * footprint is stock, dispensings and restock logs only.
 */
class PharmacistController extends Controller
{
    private function authorizeView(UnitView $unitView): void
    {
        if (!Auth::user()->views->contains('id', $unitView->id)) {
            abort(403);
        }
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/pharmacist/queue
    // Today's pharmacy queue: visited + dispensed visits for the whole
    // institution, fetched from the core and grouped by category.
    // -----------------------------------------------------------------------
    public function queue(UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $result = ModuleApi::call('core', 'visits.queue', [
            'institution_id' => $unitView->unit->institution_id,
            'statuses'       => ['visited', 'dispensed'],
        ]);

        $visits  = collect($result['visits']);
        $grouped = $visits->groupBy('category');

        $catOrder = ['opd', 'new_clinic_visit', 'recurrent_clinic_visit', 'urgent'];
        $queue    = [];

        foreach ($catOrder as $cat) {
            $queue[$cat] = $grouped->get($cat, collect())->values();
        }

        $counts = [
            'total'                  => $visits->count(),
            'pending'                => $visits->where('status', 'visited')->count(),
            'dispensed'              => $visits->where('status', 'dispensed')->count(),
            'opd'                    => $grouped->get('opd', collect())->count(),
            'new_clinic_visit'       => $grouped->get('new_clinic_visit', collect())->count(),
            'recurrent_clinic_visit' => $grouped->get('recurrent_clinic_visit', collect())->count(),
            'urgent'                 => $grouped->get('urgent', collect())->count(),
        ];

        return response()->json(compact('queue', 'counts'));
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/pharmacist/search?q=
    // -----------------------------------------------------------------------
    public function searchPatient(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $q = trim($request->input('q', ''));

        if (strlen($q) < 1) {
            return response()->json([]);
        }

        $result = ModuleApi::call('core', 'visits.search', [
            'q'              => $q,
            'institution_id' => $unitView->unit->institution_id,
        ]);

        return response()->json($result['visits']);
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/pharmacist/visit/{visit}
    // Prescription receipt: core visit + note + drug lines, merged with this
    // pharmacy's stock matches and dispensing state.
    // -----------------------------------------------------------------------
    public function visitDetail(UnitView $unitView, int $visit)
    {
        $this->authorizeView($unitView);

        $core = ModuleApi::call('core', 'visits.get', ['id' => $visit]);

        abort_unless($core['found'] ?? false, 404);
        // Central pharmacy: any visit within the same institution.
        abort_if(($core['visit']['institution_id'] ?? null) !== $unitView->unit->institution_id, 403);

        $dispensings = PrescriptionDispensing::where('visit_id', $visit)->get()->keyBy('visit_drug_id');

        $drugs = collect($core['drugs'])->map(function (array $d) use ($unitView, $dispensings) {
            // Best-match stock item (FEFO: soonest expiry first, then no-expiry)
            $stock = PharmacyStock::where('unit_view_id', $unitView->id)
                ->whereRaw('LOWER(drug_name) = LOWER(?)', [$d['name']])
                ->where('is_out_of_stock', false)
                ->where('remaining', '>', 0)
                ->orderByRaw('expiry_date IS NULL ASC')
                ->orderBy('expiry_date')
                ->first();

            $dispensing = $dispensings->get($d['id']);

            return $d + [
                'stock_id'         => $stock?->id,
                'in_stock'         => $stock !== null,
                'stock_remaining'  => $stock?->remaining,
                'dispensed_status' => $dispensing?->status,
                'dispensed_qty'    => $dispensing?->quantity_dispensed,
            ];
        });

        $catLabels = [
            'opd'                    => 'OPD',
            'new_clinic_visit'       => 'New Clinic Visit',
            'recurrent_clinic_visit' => 'Recurrent Clinic Visit',
            'urgent'                 => 'Urgent',
        ];

        $visitData = $core['visit'];
        $visitData['cat_label']  = $catLabels[$visitData['category']] ?? $visitData['category'];
        $visitData['visit_date'] = \Carbon\Carbon::parse($visitData['visit_date'])->format('d M Y');

        return response()->json([
            'visit'            => $visitData,
            'patient'          => $core['patient'] + ['gender' => ucfirst($core['patient']['gender'] ?? '')],
            'note'             => $core['note'],
            'clinic_drugs'     => $drugs->where('section', 'clinic')->values(),
            'management_drugs' => $drugs->where('section', 'management')->values(),
        ]);
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/pharmacist/visit/{visit}/dispense
    // Body: { drugs: [{ drug_id, status, qty, stock_id }] }
    // Stock moves locally; the visit's lifecycle flip is reported to the core.
    // -----------------------------------------------------------------------
    public function dispense(Request $request, UnitView $unitView, int $visit)
    {
        $this->authorizeView($unitView);

        $core = ModuleApi::call('core', 'visits.get', ['id' => $visit]);

        abort_unless($core['found'] ?? false, 404);
        abort_if(($core['visit']['institution_id'] ?? null) !== $unitView->unit->institution_id, 403);
        abort_if(($core['visit']['status'] ?? '') === 'dispensed', 422, 'This prescription is already dispensed.');

        $data = $request->validate([
            'drugs'            => 'present|array',
            'drugs.*.drug_id'  => 'required|integer',
            'drugs.*.status'   => 'required|in:prescribed,os',
            'drugs.*.qty'      => 'nullable|integer|min:1',
            'drugs.*.stock_id' => 'nullable|integer|exists:pharmacy_stock,id',
        ]);

        // The prescription lines are core data — a drug_id not on this visit
        // is either a stale page or a forged request.
        $coreDrugs = collect($core['drugs'])->keyBy('id');
        foreach ($data['drugs'] as $item) {
            abort_unless($coreDrugs->has($item['drug_id']), 422, 'Prescription line does not belong to this visit.');
        }

        DB::transaction(function () use ($data, $visit, $unitView, $coreDrugs) {
            $now = now();

            foreach ($data['drugs'] as $item) {
                $stockId = $item['stock_id'] ?? null;
                $status  = $item['status'];
                $qty     = (int) ($item['qty'] ?? 1);

                if ($status === 'prescribed' && $stockId) {
                    $stock = PharmacyStock::find($stockId);
                    if ($stock && $stock->unit_view_id === $unitView->id && !$stock->is_out_of_stock) {
                        $stock->update([
                            'remaining'  => max(0, $stock->remaining - $qty),
                            'updated_by' => Auth::id(),
                        ]);
                    }
                }

                PrescriptionDispensing::updateOrCreate(
                    ['visit_drug_id' => $item['drug_id']],
                    [
                        'visit_id'          => $visit,
                        'drug_name'         => $coreDrugs[$item['drug_id']]['name'] ?? null,
                        'stock_id'          => ($status === 'prescribed') ? $stockId : null,
                        'status'            => $status,
                        'quantity_dispensed'=> ($status === 'prescribed') ? $qty : 0,
                        'dispensed_by'      => Auth::id(),
                        'dispensed_at'      => $now,
                    ]
                );
            }
        });

        $flip = ModuleApi::call('core', 'visits.mark-dispensed', ['id' => $visit]);

        if (! ($flip['ok'] ?? false)) {
            return response()->json(['ok' => false, 'message' => $flip['error'] ?? 'Could not update the visit.'], 422);
        }

        return response()->json(['ok' => true, 'message' => 'Prescription completed successfully.']);
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/pharmacist/stock?filter=all|expiring|low|oos
    // -----------------------------------------------------------------------
    public function stockIndex(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $filter = $request->input('filter', 'all');

        $query = PharmacyStock::where('unit_view_id', $unitView->id)->orderBy('drug_name');

        match ($filter) {
            'expiring' => $query->expiringSoon(30),
            'low'      => $query->nearOutOfStock(),
            'oos'      => $query->outOfStock(),
            default    => null,
        };

        $stocks = $query->get()->map(fn($s) => $this->serializeStock($s));

        return response()->json(compact('stocks'));
    }

    // -----------------------------------------------------------------------
    // POST /{unitView}/pharmacist/stock
    // -----------------------------------------------------------------------
    public function stockStore(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $data = $request->validate([
            'drug_name'           => 'required|string|max:200',
            'initial_amount'      => 'required|numeric|min:1|max:999999',
            'expiry_date'         => 'nullable|date|after_or_equal:today',
            'low_stock_threshold' => 'nullable|numeric|min:1',
            'notes'               => 'nullable|string|max:500',
        ]);

        $stock = PharmacyStock::create([
            'unit_view_id'        => $unitView->id,
            'drug_name'           => $data['drug_name'],
            'initial_amount'      => $data['initial_amount'],
            'remaining'           => $data['initial_amount'],
            'expiry_date'         => $data['expiry_date'] ?? null,
            'is_out_of_stock'     => false,
            'low_stock_threshold' => $data['low_stock_threshold'] ?? 10,
            'notes'               => $data['notes'] ?? null,
            'created_by'          => Auth::id(),
        ]);

        PharmacyRestockLog::create([
            'unit_view_id' => $unitView->id,
            'stock_id'     => $stock->id,
            'drug_name'    => $stock->drug_name,
            'action'       => 'new_stock',
            'amount'       => $stock->initial_amount,
            'expiry_date'  => $stock->expiry_date,
            'notes'        => $stock->notes,
            'performed_by' => Auth::id(),
        ]);

        return response()->json(['ok' => true, 'stock' => $this->serializeStock($stock)]);
    }

    // -----------------------------------------------------------------------
    // PATCH /{unitView}/pharmacist/stock/{stock}/oos
    // -----------------------------------------------------------------------
    public function stockToggleOos(UnitView $unitView, PharmacyStock $stock)
    {
        $this->authorizeView($unitView);
        abort_if($stock->unit_view_id !== $unitView->id, 403);

        $stock->update([
            'is_out_of_stock' => !$stock->is_out_of_stock,
            'updated_by'      => Auth::id(),
        ]);

        $stock->refresh();

        return response()->json([
            'ok'             => true,
            'is_out_of_stock'=> $stock->is_out_of_stock,
            'stock_status'   => $stock->stock_status,
        ]);
    }

    // -----------------------------------------------------------------------
    // PATCH /{unitView}/pharmacist/stock/{stock}/restock
    // -----------------------------------------------------------------------
    public function stockRestock(Request $request, UnitView $unitView, PharmacyStock $stock)
    {
        $this->authorizeView($unitView);
        abort_if($stock->unit_view_id !== $unitView->id, 403);

        $data = $request->validate([
            'add_amount'  => 'required|numeric|min:1|max:999999',
            'expiry_date' => 'nullable|date|after_or_equal:today',
            'notes'       => 'nullable|string|max:500',
        ]);

        $stock->update([
            'initial_amount'  => $stock->initial_amount + $data['add_amount'],
            'remaining'       => $stock->remaining      + $data['add_amount'],
            'expiry_date'     => $data['expiry_date'] ?? $stock->expiry_date,
            'notes'           => array_key_exists('notes', $data) ? $data['notes'] : $stock->notes,
            'is_out_of_stock' => false,
            'updated_by'      => Auth::id(),
        ]);

        $stock->refresh();

        PharmacyRestockLog::create([
            'unit_view_id' => $unitView->id,
            'stock_id'     => $stock->id,
            'drug_name'    => $stock->drug_name,
            'action'       => 'restock',
            'amount'       => (int) $data['add_amount'],
            'expiry_date'  => $data['expiry_date'] ?? null,
            'notes'        => $data['notes'] ?? null,
            'performed_by' => Auth::id(),
        ]);

        return response()->json(['ok' => true, 'stock' => $this->serializeStock($stock)]);
    }

    // -----------------------------------------------------------------------
    // DELETE /{unitView}/pharmacist/stock/{stock}
    // -----------------------------------------------------------------------
    public function stockDestroy(UnitView $unitView, PharmacyStock $stock)
    {
        $this->authorizeView($unitView);
        abort_if($stock->unit_view_id !== $unitView->id, 403);

        $stock->delete();

        return response()->json(['ok' => true]);
    }

    // -----------------------------------------------------------------------
    // GET /{unitView}/pharmacist/log?from=YYYY-MM-DD&to=YYYY-MM-DD
    // Module-only queries — drug_name is denormalized onto dispensings.
    // -----------------------------------------------------------------------
    public function stockLog(Request $request, UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $from = $request->input('from', now()->toDateString());
        $to   = $request->input('to',   now()->toDateString());

        $consumption = DB::table('prescription_dispensings as pd')
            ->join('pharmacy_stock as ps', 'pd.stock_id', '=', 'ps.id')
            ->where('ps.unit_view_id', $unitView->id)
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

        $restock = PharmacyRestockLog::where('unit_view_id', $unitView->id)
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

        $expired = PharmacyStock::where('unit_view_id', $unitView->id)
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

    // -----------------------------------------------------------------------
    // GET /{unitView}/pharmacist/alerts
    // -----------------------------------------------------------------------
    public function stockAlerts(UnitView $unitView)
    {
        $this->authorizeView($unitView);

        $base = PharmacyStock::where('unit_view_id', $unitView->id);

        $pending = ModuleApi::callSoft('core', 'visits.queue', [
            'institution_id' => $unitView->unit->institution_id,
            'statuses'       => ['visited'],
        ]);

        return response()->json([
            'expiring_soon' => (clone $base)->expiringSoon(30)->count(),
            'near_oos'      => (clone $base)->nearOutOfStock()->count(),
            'out_of_stock'  => (clone $base)->outOfStock()->count(),
            'queue_pending' => count($pending['visits'] ?? []),
        ]);
    }

    private function serializeStock(PharmacyStock $s): array
    {
        return [
            'id'                  => $s->id,
            'drug_name'           => $s->drug_name,
            'initial_amount'      => $s->initial_amount,
            'remaining'           => $s->remaining,
            'expiry_date'         => $s->expiry_date?->format('Y-m-d'),
            'expiry_display'      => $s->expiry_date?->format('d M Y'),
            'days_until_expiry'   => $s->days_until_expiry,
            'is_out_of_stock'     => $s->is_out_of_stock,
            'stock_status'        => $s->stock_status,
            'low_stock_threshold' => $s->low_stock_threshold,
            'notes'               => $s->notes,
        ];
    }
}

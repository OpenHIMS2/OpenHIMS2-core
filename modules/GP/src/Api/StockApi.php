<?php

namespace App\Modules\GP\Api;

use App\Facades\ModuleApi;
use App\Modules\GP\Models\PharmacyStock;

/**
 * The GP module's API surface — what other modules and the GMC core may ask
 * of the pharmacy. The doctor's prescribing pad calls stock.availability for
 * its live in-stock badge.
 */
class StockApi
{
    /** Is a drug available anywhere in this institution's pharmacy views? */
    public function availability(array $params): array
    {
        $drug          = trim($params['drug'] ?? '');
        $institutionId = (int) ($params['institution_id'] ?? 0);

        if ($drug === '' || ! $institutionId) {
            return ['in_stock' => false, 'remaining' => 0];
        }

        $remaining = PharmacyStock::whereIn('unit_view_id', $this->institutionViewIds($institutionId))
            ->whereRaw('LOWER(drug_name) = LOWER(?)', [$drug])
            ->where('is_out_of_stock', false)
            ->where('remaining', '>', 0)
            ->sum('remaining');

        return ['in_stock' => $remaining > 0, 'remaining' => (int) $remaining];
    }

    /** Stock levels for every drug in the institution's pharmacies. */
    public function levels(array $params): array
    {
        $institutionId = (int) ($params['institution_id'] ?? 0);

        $stocks = PharmacyStock::whereIn('unit_view_id', $this->institutionViewIds($institutionId))
            ->orderBy('drug_name')
            ->get()
            ->map(fn ($s) => [
                'drug_name'    => $s->drug_name,
                'remaining'    => $s->remaining,
                'stock_status' => $s->stock_status,
                'expiry_date'  => $s->expiry_date?->toDateString(),
            ])
            ->all();

        return ['stocks' => $stocks];
    }

    private function institutionViewIds(int $institutionId): array
    {
        $result = ModuleApi::callSoft('core', 'units.views-for-institution', [
            'institution_id' => $institutionId,
        ]);

        return $result['view_ids'] ?? [];
    }
}

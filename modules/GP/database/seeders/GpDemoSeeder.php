<?php

namespace Database\Seeders\Modules\GP;

use App\Models\UnitView;
use App\Models\User;
use App\Modules\GP\Models\PharmacyRestockLog;
use App\Modules\GP\Models\PharmacyStock;
use Illuminate\Database\Seeder;

/**
 * Demo pharmacy stock for the first GP pharmacist view. Run by DemoSeeder
 * when the GP module is enabled; idempotent by (unit_view_id, drug_name).
 */
class GpDemoSeeder extends Seeder
{
    public function run(): void
    {
        $pharmacistView = UnitView::whereHas('viewTemplate', fn ($q) => $q->where('code', 'gp-pharmacist'))->first();

        if (! $pharmacistView) {
            $this->command?->warn('GP demo: no gp-pharmacist unit view exists yet — create a GP unit first.');

            return;
        }

        $admin = User::where('role', 'admin')->first();

        $stocks = [
            ['drug_name' => 'Paracetamol',    'initial_amount' => 5000, 'remaining' => 4200, 'expiry_days' => 400],
            ['drug_name' => 'Amoxicillin',    'initial_amount' => 2000, 'remaining' => 350,  'expiry_days' => 200],
            ['drug_name' => 'Metformin',      'initial_amount' => 3000, 'remaining' => 2100, 'expiry_days' => 300],
            ['drug_name' => 'Losartan',       'initial_amount' => 2500, 'remaining' => 60,   'expiry_days' => 150],
            ['drug_name' => 'Atorvastatin',   'initial_amount' => 1500, 'remaining' => 900,  'expiry_days' => 500],
            ['drug_name' => 'Omeprazole',     'initial_amount' => 1800, 'remaining' => 0,    'expiry_days' => 250],
            ['drug_name' => 'Salbutamol',     'initial_amount' => 600,  'remaining' => 480,  'expiry_days' => 25],
            ['drug_name' => 'Chlorphenamine', 'initial_amount' => 900,  'remaining' => 700,  'expiry_days' => null],
        ];

        foreach ($stocks as $row) {
            $stock = PharmacyStock::firstOrCreate(
                ['unit_view_id' => $pharmacistView->id, 'drug_name' => $row['drug_name']],
                [
                    'initial_amount'      => $row['initial_amount'],
                    'remaining'           => $row['remaining'],
                    'expiry_date'         => $row['expiry_days'] ? now()->addDays($row['expiry_days'])->toDateString() : null,
                    'is_out_of_stock'     => $row['remaining'] === 0,
                    'low_stock_threshold' => 100,
                    'created_by'          => $admin?->id,
                ]
            );

            if ($stock->wasRecentlyCreated) {
                PharmacyRestockLog::create([
                    'unit_view_id' => $pharmacistView->id,
                    'stock_id'     => $stock->id,
                    'drug_name'    => $stock->drug_name,
                    'action'       => 'new_stock',
                    'amount'       => $stock->initial_amount,
                    'expiry_date'  => $stock->expiry_date,
                    'performed_by' => $admin?->id,
                ]);
            }
        }

        $this->command?->info('GP demo: pharmacy stock seeded for view #' . $pharmacistView->id . '.');
    }
}

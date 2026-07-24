<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-off deployment cleanup: strip the demo institutions, units, views, staff
 * and every patient/clinical record so the system goes live empty — while
 * KEEPING the reference data a live system needs from day one.
 *
 *   Kept:    admin user(s), unit/view templates, terminology (categories,
 *            terms and their concept_mappings), the RxNorm mirror, and the
 *            drug formulary (drug_names + drug_name_defaults + their codings).
 *   Removed: institutions, units, unit_views, non-admin users, all patient and
 *            visit data, surgery cases, and pharmacy stock/restock logs.
 *
 *   php artisan app:reset-for-production            # asks to confirm
 *   php artisan app:reset-for-production --force    # no prompt (scripted)
 */
class ResetForProduction extends Command
{
    protected $signature = 'app:reset-for-production {--force : Skip the confirmation prompt}';

    protected $description = 'Remove demo institutions/units/views/users and all patient records for a live deployment (keeps admin, templates, terminology, RxNorm, drug formulary)';

    /**
     * Deleted in FK-safe order: children before parents. concept_mappings,
     * drug_names, drug_name_defaults, terminology_*, rxnorm_concepts, api_keys
     * and the *_templates tables are deliberately absent — they are kept.
     */
    private const TABLES = [
        'surgery_cases',
        'pharmacy_restock_logs',
        'pharmacy_stock',
        'prescription_dispensings',
        'visit_drug_changes',
        'visit_drugs',
        'investigations',
        'blood_pressure_readings',
        'visit_notes',
        'clinic_visits',
        'patient_allergies',
        'patients',
        'user_views',
        'user_units',
        'unit_views',
        'units',
        'institutions',
    ];

    public function handle(): int
    {
        $this->warn('This permanently deletes ALL demo institutions, units, views, non-admin');
        $this->warn('users and every patient/clinical/pharmacy-stock record.');
        $this->line('Kept: admin user(s), templates, terminology, RxNorm mirror, drug formulary.');
        $this->newLine();

        $nonAdminUsers = DB::table('users')->where('role', '!=', 'admin')->count();
        $patients      = DB::table('patients')->count();
        $institutions  = DB::table('institutions')->count();
        $this->line("About to remove: {$institutions} institutions, {$nonAdminUsers} non-admin users, {$patients} patients (plus all their visits).");
        $this->newLine();

        if (! $this->option('force') && ! $this->confirm('Take a database backup first, then proceed?')) {
            $this->info('Aborted. Nothing was changed.');
            return self::SUCCESS;
        }

        DB::transaction(function () {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            foreach (self::TABLES as $table) {
                // Module tables (surgery_cases, pharmacy_*) exist only when
                // their module is installed. The `modules` registry itself is
                // kept — installed modules stay installed through a reset.
                if (! Schema::hasTable($table)) {
                    $this->line(sprintf('  skipped %-24s (module not installed)', $table));
                    continue;
                }

                $deleted = DB::table($table)->delete();
                $this->line(sprintf('  cleared %-24s (%d rows)', $table, $deleted));
            }

            // Keep admin accounts only; drop clinical/unit-admin/demo staff.
            $users = DB::table('users')->where('role', '!=', 'admin')->delete();
            $this->line(sprintf('  cleared %-24s (%d rows)', 'users (non-admin)', $users));

            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        });

        $this->newLine();
        $this->info('Done. System is clean and ready for live data.');
        $this->line('Remaining: '
            . DB::table('users')->count() . ' user(s), '
            . DB::table('drug_names')->count() . ' drugs, '
            . DB::table('terminology_terms')->count() . ' terminology terms, '
            . DB::table('rxnorm_concepts')->count() . ' RxNorm concepts.');

        return self::SUCCESS;
    }
}

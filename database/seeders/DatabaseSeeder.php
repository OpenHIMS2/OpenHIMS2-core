<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Core-only seeding — safe on a bare install with no modules present.
     * Module data (templates, demo rows) is seeded by the module installer.
     */
    public function run(): void
    {
        $this->call([
            CoreTemplateSeeder::class,
            AdminSeeder::class,
            TerminologyCategorySeeder::class,
            PresentingComplaintSeeder::class,
            PastMedicalHistorySeeder::class,
            PastSurgicalHistorySeeder::class,
            MenstrualHistorySeeder::class,
            DiagnosisSeeder::class,
            ExaminationFindingSeeder::class,
            InvestigationSeeder::class,
            ComponentSeeder::class,
        ]);
    }
}

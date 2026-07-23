<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UnitTemplateSeeder::class,
            ViewTemplateSeeder::class,
            AdminSeeder::class,
            TerminologyCategorySeeder::class,
            PresentingComplaintSeeder::class,
            PastMedicalHistorySeeder::class,
            PastSurgicalHistorySeeder::class,
            MenstrualHistorySeeder::class,
            DiagnosisSeeder::class,
            ExaminationFindingSeeder::class,
            InvestigationSeeder::class,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\UnitTemplate;
use App\Models\ViewTemplate;
use Illuminate\Database\Seeder;

/**
 * Seeds only the core (GMC) unit template. Every other unit template is
 * created by the module installer from its package's module.json — seeding
 * them here would resurrect templates whose modules are not installed.
 */
class CoreTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $gmc = UnitTemplate::updateOrCreate(
            ['code' => 'GMC'],
            [
                'name'         => 'General Medical Clinic',
                'description'  => 'Core clinic: patient registration, queue, visit notes, prescribing.',
                'module_id'    => null,
                'capabilities' => ['queue', 'prescribing', 'bp_trends', 'inv_charts'],
                'is_system'    => true,
            ]
        );

        $views = [
            ['name' => 'GMC - Doctor View', 'code' => 'gmc-doctor', 'blade_path' => 'clinical.gmc.doctor'],
            ['name' => 'GMC - Clerk View',  'code' => 'gmc-clerk',  'blade_path' => 'clinical.gmc.clerk'],
            ['name' => 'GMC - Nurse View',  'code' => 'gmc-nurse',  'blade_path' => 'clinical.gmc.nurse'],
        ];

        foreach ($views as $view) {
            ViewTemplate::updateOrCreate(
                ['code' => $view['code']],
                $view + ['unit_template_id' => $gmc->id, 'module_id' => null, 'is_system' => true]
            );
        }
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('unit_templates')->insertOrIgnore([
            'name'       => 'Orthopedic Clinic - surgery register',
            'code'       => 'ORTHO',
            'is_system'  => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ortho = DB::table('unit_templates')->where('code', 'ORTHO')->first();
        if (!$ortho) {
            return;
        }

        foreach ([
            ['name' => 'Ortho - Doctor View', 'code' => 'ortho-doctor', 'blade_path' => 'clinical.ortho.doctor'],
            ['name' => 'Ortho - Nurse View',  'code' => 'ortho-nurse',  'blade_path' => 'clinical.ortho.nurse'],
        ] as $row) {
            DB::table('view_templates')->insertOrIgnore(array_merge($row, [
                'unit_template_id' => $ortho->id,
                'is_system'        => true,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]));
        }
    }

    public function down(): void
    {
        DB::table('view_templates')->whereIn('code', ['ortho-doctor', 'ortho-nurse'])->delete();
        DB::table('unit_templates')->where('code', 'ORTHO')->delete();
    }
};

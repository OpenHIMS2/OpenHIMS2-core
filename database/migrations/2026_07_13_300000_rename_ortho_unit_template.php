<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('unit_templates')
            ->where('code', 'ORTHO')
            ->update(['name' => 'Orthopedic Clinic - surgery register', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('unit_templates')
            ->where('code', 'ORTHO')
            ->update(['name' => 'Orthopedic Unit', 'updated_at' => now()]);
    }
};

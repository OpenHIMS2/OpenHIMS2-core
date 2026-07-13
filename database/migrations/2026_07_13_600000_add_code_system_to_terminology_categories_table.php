<?php

use App\Models\TerminologyCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Binds a terminology box to the code system its terms should be coded against,
 * so the admin UI knows which server to search when a term is added to that box.
 * Null means the box is free text — no published system fits durations,
 * instructions or examination findings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('terminology_categories', function (Blueprint $table) {
            $table->string('code_system', 32)->nullable()->after('description');
        });

        foreach (config('terminology.category_defaults') as $slug => $system) {
            TerminologyCategory::where('slug', $slug)->update(['code_system' => $system]);
        }
    }

    public function down(): void
    {
        Schema::table('terminology_categories', function (Blueprint $table) {
            $table->dropColumn('code_system');
        });
    }
};

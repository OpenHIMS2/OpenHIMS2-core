<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row = one FHIR Coding on a local concept (drug name or terminology term).
        Schema::create('concept_mappings', function (Blueprint $table) {
            $table->id();
            $table->morphs('mappable');
            $table->string('system', 32);
            $table->string('code', 64);
            $table->string('display')->nullable();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();
            $table->unique(['mappable_type', 'mappable_id', 'system', 'code'], 'concept_mappings_unique');
            $table->index(['system', 'code']);
        });

        // Local mirror of the RxNorm concept list (php artisan rxnorm:sync).
        Schema::create('rxnorm_concepts', function (Blueprint $table) {
            $table->string('rxcui', 16)->primary();
            $table->string('name');
            $table->string('tty', 8);
            $table->timestamps();
            $table->index('name');
            $table->index('tty');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rxnorm_concepts');
        Schema::dropIfExists('concept_mappings');
    }
};

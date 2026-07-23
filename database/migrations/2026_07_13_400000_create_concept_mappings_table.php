<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row = one FHIR Coding attached to a local concept.
 *
 * Polymorphic so drug_names and terminology_terms (and anything coded later)
 * share a single mapping table, and so a concept can carry several codings from
 * different systems at once — which is the whole point of a mapping table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('concept_mappings', function (Blueprint $table) {
            $table->id();
            $table->morphs('mappable');                  // mappable_type + mappable_id
            $table->string('system', 32);                // rxnorm | icd10cm | loinc
            $table->string('code', 64);
            $table->string('display', 255)->nullable();  // display at time of binding
            $table->boolean('is_primary')->default(true);
            $table->timestamps();

            // The same code cannot be attached twice to the same concept.
            $table->unique(['mappable_type', 'mappable_id', 'system', 'code'], 'concept_mappings_unique');

            // Reverse lookup: "which local concepts mean E11.9?"
            $table->index(['system', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concept_mappings');
    }
};

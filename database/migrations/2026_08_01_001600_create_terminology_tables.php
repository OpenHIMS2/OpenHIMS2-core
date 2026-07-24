<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * terminology_categories.module_id NULL = core box; set = the box was
     * installed by (and is hidden together with) that module.
     * Terms link to their box by slug string, not FK — the historical
     * extensibility seam for clinical vocabulary.
     */
    public function up(): void
    {
        Schema::create('terminology_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 50)->unique();
            $table->text('description')->nullable();
            $table->string('code_system', 32)->nullable();
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->boolean('is_system')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('terminology_terms', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('term');
            $table->timestamps();
            $table->unique(['category', 'term']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terminology_terms');
        Schema::dropIfExists('terminology_categories');
    }
};

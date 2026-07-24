<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reusable clinical UI components — the registry behind /admin/components.
     *
     * `components` is the catalogue: one row per reusable block (patient
     * registration, blood pressure, investigations, drug tables, terminology
     * input). Core components carry module_id NULL; a module that ships its own
     * component owns its row and loses it on uninstall.
     *
     * `component_usages` is DERIVED, never hand-written: `components:sync`
     * scans the blades for `<x-ohims.* />` tags and rewrites the table. It
     * answers the question the admin detail page asks — which module, which
     * view, which short code, and (for terminology inputs) which box is bound
     * to which terminology category.
     */
    public function up(): void
    {
        Schema::create('components', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();          // short code, e.g. BP-VITAL
            $table->string('slug', 64)->unique();           // blade tag suffix, e.g. blood-pressure
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('group', 32)->default('clinical');
            $table->string('icon', 48)->default('bi-puzzle');
            $table->string('accent', 16)->default('#4f46e5');
            $table->string('view', 160);                    // components.ohims.blood-pressure
            $table->string('version', 16)->default('1.0.0');
            $table->json('props')->nullable();              // documented props: name/type/required/description
            $table->json('requires')->nullable();           // short codes of components this one depends on
            $table->json('capabilities')->nullable();       // unit_template capabilities it expects
            $table->json('routes')->nullable();             // named routes the component calls
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->enum('status', ['enabled', 'disabled'])->default('enabled');
            $table->boolean('is_system')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'sort_order']);
        });

        Schema::create('component_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('component_id')->constrained('components')->cascadeOnDelete();
            $table->string('module_code', 32)->default('core');   // 'core' or the owning module code
            $table->string('module_name', 120)->default('GMC Core');
            $table->string('view_name', 160);                     // "GMC — Doctor Visit"
            $table->string('blade_path', 200);                    // clinical.gmc.doctor.visit
            $table->string('short_code', 64);                     // the code= written at the call site
            $table->string('box_label', 120)->nullable();          // terminology input: the box's name
            $table->string('terminology_category', 64)->nullable(); // terminology input: linked box slug
            $table->unsignedInteger('source_line')->nullable();
            $table->timestamps();

            $table->index(['component_id', 'module_code']);
            $table->index('blade_path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('component_usages');
        Schema::dropIfExists('components');
    }
};

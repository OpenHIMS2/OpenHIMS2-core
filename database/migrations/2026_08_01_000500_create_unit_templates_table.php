<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A unit template describes a kind of clinical unit (GMC, Pharmacy, ...).
     * module_id NULL = owned by the core (GMC) or created by hand in the admin
     * panel; set = provided by an installed module and lifecycle-managed by it.
     * capabilities lists which core features the template's units use
     * (queue, prescribing, bp_trends, inv_charts, pharmacy_dispense, surgical_register).
     */
    public function up(): void
    {
        Schema::create('unit_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->text('description')->nullable();
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->json('capabilities')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_templates');
    }
};

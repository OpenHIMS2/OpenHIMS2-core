<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Core queue/visit table shared by every queue-capable unit template.
     * 'dispensed' is a generic lifecycle state (a fulfilled visit), so it stays
     * core even though only pharmacy-capable modules set it.
     */
    public function up(): void
    {
        Schema::create('clinic_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->date('visit_date');
            $table->unsignedSmallInteger('visit_number');
            $table->unsignedTinyInteger('queue_session')->default(1);
            $table->enum('category', ['opd', 'new_clinic_visit', 'recurrent_clinic_visit', 'urgent'])
                ->nullable()->default('opd');
            $table->string('opd_number', 20)->nullable();
            $table->decimal('height', 5, 1)->nullable();
            $table->decimal('weight', 5, 1)->nullable();
            $table->unsignedSmallInteger('bp_systolic')->nullable();
            $table->unsignedSmallInteger('bp_diastolic')->nullable();
            $table->string('clinic_number', 50)->nullable();
            $table->enum('status', ['waiting', 'in_progress', 'visited', 'cancelled', 'dispensed'])
                ->default('waiting');
            $table->foreignId('registered_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['unit_id', 'visit_date', 'category', 'queue_session', 'visit_number'],
                'cv_unit_date_cat_sess_num_unique');
            $table->index(['unit_id', 'visit_date', 'status'], 'cv_unit_date_status');
            $table->index(['patient_id', 'visit_date'], 'cv_patient_date');
            $table->index(['institution_id', 'visit_date'], 'cv_institution_date');
            $table->index('visit_date', 'cv_visit_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_visits');
    }
};

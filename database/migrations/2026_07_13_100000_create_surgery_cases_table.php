<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surgery_cases', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();

            // Registration number: TYPE/SEQ/YEAR, e.g. TKR/001/2026
            $table->enum('arthroplasty_type', ['THR', 'TKR', 'TSR']);
            $table->unsignedInteger('reg_seq');
            $table->unsignedSmallInteger('reg_year');
            $table->string('reg_no', 30)->unique();

            $table->enum('surgery_category', ['new', 'revision'])->default('new');
            $table->enum('side', ['left', 'right']);
            $table->string('implant_detail', 40)->nullable();  // THR: Cemented/Uncemented · TKR: Normal/LCCK
            $table->string('indication')->nullable();
            $table->string('clinic_no', 50)->nullable();
            $table->string('blood_group', 5)->nullable();

            $table->json('comorbidities')->nullable();      // ["DM","HTN"]
            $table->string('comorbidity_other')->nullable();
            $table->json('anticoagulants')->nullable();     // ["Warfarin"]
            $table->json('referrals')->nullable();          // {"2D echo": {"done": true, "date": "2026-07-01"}}

            $table->boolean('surgery_done')->default(false);
            $table->date('surgery_date')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Sequence is unique per type + year across the system (matches the paper register)
            $table->unique(['arthroplasty_type', 'reg_seq', 'reg_year'], 'surgery_cases_type_seq_year_unique');

            $table->index(['unit_id', 'arthroplasty_type']);
            $table->index(['unit_id', 'surgery_done']);
            $table->index('patient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surgery_cases');
    }
};

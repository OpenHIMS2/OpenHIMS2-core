<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ORTHO module table — one arthroplasty case per row, registered
     * TYPE/NNN/YYYY. patient_id / unit_id / created_by reference core rows
     * as plain ints (no cross-boundary FK).
     */
    public function up(): void
    {
        Schema::create('surgery_cases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('patient_id')->index();
            $table->unsignedBigInteger('unit_id');
            $table->enum('arthroplasty_type', ['THR', 'TKR', 'TSR']);
            $table->unsignedInteger('reg_seq');
            $table->unsignedSmallInteger('reg_year');
            $table->string('reg_no', 30)->unique();
            $table->enum('surgery_category', ['new', 'revision'])->default('new');
            $table->boolean('is_priority')->default(false);
            $table->enum('side', ['left', 'right']);
            $table->string('implant_detail', 40)->nullable();
            $table->string('indication')->nullable();
            $table->string('clinic_no', 50)->nullable();
            $table->string('blood_group', 5)->nullable();
            $table->json('comorbidities')->nullable();
            $table->string('comorbidity_other')->nullable();
            $table->json('anticoagulants')->nullable();
            $table->json('referrals')->nullable();
            $table->json('postponements')->nullable();
            $table->boolean('surgery_done')->default(false);
            $table->date('surgery_date')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['arthroplasty_type', 'reg_seq', 'reg_year'], 'surgery_cases_type_seq_year_unique');
            $table->index(['unit_id', 'arthroplasty_type']);
            $table->index(['unit_id', 'surgery_done']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surgery_cases');
    }
};

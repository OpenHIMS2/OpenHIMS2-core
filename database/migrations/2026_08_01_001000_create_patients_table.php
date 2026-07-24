<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('dob')->nullable();
            $table->smallInteger('age')->nullable();
            $table->enum('gender', ['male', 'female', 'other']);
            $table->string('nic')->nullable()->unique();
            $table->string('mobile')->nullable()->unique();
            $table->string('phn')->nullable()->unique();
            $table->string('guardian_nic')->nullable();
            $table->string('guardian_mobile')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('patient_allergies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->string('allergen');
            $table->string('code_system', 32)->nullable();
            $table->string('code', 64)->nullable();
            $table->timestamps();
            $table->unique(['patient_id', 'allergen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_allergies');
        Schema::dropIfExists('patients');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The common patient registration record — who the patient is, and nothing
     * about why they attended. Visits, notes, readings and prescriptions all
     * hang off this row; it is the only place a person is described, so a
     * patient registered at one unit is the same patient at every other.
     *
     * Columns are laid out to match FHIR R4 Patient element by element, and the
     * coded ones store the code the standard publishes (see config/patients.php),
     * so `Mapper::patient()` reads columns straight out rather than translating.
     * Nothing here is derived from a visit — that is what makes this table
     * shareable across modules.
     */
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            // ── Patient.name (HumanName) ────────────────────────────────────
            // `name` is the official full text as written on the ID document;
            // the parts are optional because many records only ever have the
            // whole string, and FHIR allows text without parts.
            $table->string('name');
            $table->string('family_name')->nullable();
            $table->string('given_name')->nullable();

            // ── Patient.birthDate / age ─────────────────────────────────────
            // Age is kept for the patient who does not know a date of birth —
            // common enough here that refusing the record is not an option.
            $table->date('dob')->nullable();
            $table->smallInteger('age')->nullable();

            // ── Patient.gender (required binding: administrative-gender) ────
            $table->enum('gender', ['male', 'female', 'other', 'unknown']);

            // ── Patient.identifier ──────────────────────────────────────────
            $table->string('nic')->nullable()->unique();
            $table->string('passport_no')->nullable();
            $table->string('phn')->nullable()->unique();

            // ── Patient.telecom (ContactPoint) ──────────────────────────────
            $table->string('mobile')->nullable()->unique();
            $table->string('phone_home')->nullable();
            $table->string('email')->nullable();

            // ── Patient.address (Address) ───────────────────────────────────
            // `address` stays the free-text line the clerk types and maps to
            // Address.text; the parts are filled in when they are known, and a
            // consumer that can only read text still gets a usable address.
            $table->text('address')->nullable();
            $table->string('address_city')->nullable();
            $table->string('address_district')->nullable();
            $table->string('address_postal_code', 20)->nullable();
            $table->char('address_country', 2)->nullable()->default('LK');

            // ── Patient.maritalStatus / communication ───────────────────────
            $table->string('marital_status', 8)->nullable();
            $table->string('preferred_language', 8)->nullable();

            // ── Patient.deceased[x] ─────────────────────────────────────────
            $table->date('deceased_date')->nullable();

            // ── Patient.contact — the guardian ──────────────────────────────
            $table->string('guardian_name')->nullable();
            $table->string('guardian_relationship', 16)->nullable();
            $table->string('guardian_nic')->nullable();
            $table->string('guardian_mobile')->nullable();

            // ── Patient.managingOrganization + registration provenance ──────
            // Which institution holds the record, and who first entered it.
            // Nullable throughout: a patient predating this column, or one
            // registered by a since-deleted user, is still a valid patient.
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('registered_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('registered_at')->nullable();

            $table->timestamps();

            $table->index('name');
            $table->index(['institution_id', 'created_at']);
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

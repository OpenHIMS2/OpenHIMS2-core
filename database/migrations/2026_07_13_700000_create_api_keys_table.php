<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Credentials for external systems (HHIMS, OpenMRS, …) calling the FHIR API.
 *
 * Only a hash of the key is stored — a stolen database must not yield working
 * credentials. The prefix is kept in clear so a key can be identified in the UI
 * and in logs without being reconstructable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->string('name');                          // "OpenMRS bridge — Kandy"
            $table->string('key_prefix', 16)->unique();      // shown in the UI
            $table->string('key_hash', 64)->index();         // sha256 of the full key
            $table->json('scopes');                          // ["patient.read", ...]
            $table->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_keys');
    }
};

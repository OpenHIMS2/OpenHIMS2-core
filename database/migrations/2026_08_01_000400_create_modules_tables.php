<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The module registry. A row exists only once a module has been installed;
     * "available" modules are discovered by scanning modules/<CODE>/module.json.
     * Uninstall never drops data — modules are only ever disabled (status flip).
     */
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('version', 20);
            $table->json('manifest');                       // module.json snapshot at install time
            $table->enum('status', ['enabled', 'disabled'])->default('enabled');
            $table->timestamp('installed_at')->nullable();
            $table->foreignId('installed_by')->nullable()->constrained('users')->nullOnDelete();
            // No FK: api_keys itself references modules, and MySQL cannot create
            // both constraints before both tables exist.
            $table->unsignedBigInteger('api_key_id')->nullable();
            $table->timestamps();
        });

        // Ledger of migrations the installer ran for a module. Execution truth
        // lives in Laravel's own `migrations` table; this copy exists so the
        // admin detail page can show per-module history.
        Schema::create('module_migrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->string('migration');
            $table->integer('batch');
            $table->timestamp('ran_at')->nullable();
            $table->unique(['module_id', 'migration']);
        });

        // Audit of files the installer copied (source in modules/<CODE>/,
        // target inside the app). Drives the detail page and --force re-copy.
        Schema::create('module_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->string('source', 300);
            $table->string('target', 300);
            $table->timestamp('copied_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_files');
        Schema::dropIfExists('module_migrations');
        Schema::dropIfExists('modules');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Local mirror of the RxNorm concepts we prescribe against, populated by
 * `php artisan rxnorm:sync`.
 *
 * RxNav has no prefix-search endpoint at ingredient level, so searching it live
 * per keystroke is not possible. It will however hand over the entire concept
 * list in one request, so we mirror it and search locally — which also means
 * drug entry keeps working when the hospital has no route to the internet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rxnorm_concepts', function (Blueprint $table) {
            $table->string('rxcui', 16)->primary();
            $table->string('name', 255);
            $table->string('tty', 8);          // IN (ingredient) | PIN | BN (brand)
            $table->timestamps();

            $table->index('name');
            $table->index('tty');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rxnorm_concepts');
    }
};

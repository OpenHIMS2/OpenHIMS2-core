<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_units', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->primary(['user_id', 'unit_id']);
        });

        Schema::create('user_views', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('unit_view_id')->constrained('unit_views')->cascadeOnDelete();
            $table->primary(['user_id', 'unit_view_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_views');
        Schema::dropIfExists('user_units');
    }
};

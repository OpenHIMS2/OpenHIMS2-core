<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surgery_cases', function (Blueprint $table) {
            // Priority cases sit at the top of the pending register.
            $table->boolean('is_priority')->default(false)->after('surgery_category');
        });
    }

    public function down(): void
    {
        Schema::table('surgery_cases', function (Blueprint $table) {
            $table->dropColumn('is_priority');
        });
    }
};

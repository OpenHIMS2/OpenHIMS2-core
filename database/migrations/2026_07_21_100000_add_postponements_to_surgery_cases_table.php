<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surgery_cases', function (Blueprint $table) {
            // A log of postponements: [{"date","reason","reason_other","by","at"}, …]
            $table->json('postponements')->nullable()->after('referrals');
        });
    }

    public function down(): void
    {
        Schema::table('surgery_cases', function (Blueprint $table) {
            $table->dropColumn('postponements');
        });
    }
};

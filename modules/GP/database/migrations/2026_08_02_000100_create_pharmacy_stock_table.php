<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * GP module table. unit_view_id / created_by / updated_by reference core
     * rows but carry no FK constraint — module tables never hold foreign keys
     * into core tables, so the module can be installed/disabled without
     * entangling core DDL.
     */
    public function up(): void
    {
        Schema::create('pharmacy_stock', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_view_id');
            $table->string('drug_name', 200);
            $table->unsignedInteger('initial_amount')->default(0);
            $table->unsignedInteger('remaining')->default(0);
            $table->date('expiry_date')->nullable();
            $table->boolean('is_out_of_stock')->default(false);
            $table->unsignedSmallInteger('low_stock_threshold')->default(10);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->index(['unit_view_id', 'drug_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_stock');
    }
};

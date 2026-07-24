<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * visit_id / visit_drug_id / dispensed_by point at core rows (plain ints,
     * no cross-boundary FK). stock_id stays a real FK — pharmacy_stock is
     * module-internal.
     */
    public function up(): void
    {
        Schema::create('prescription_dispensings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('visit_id')->index();
            $table->unsignedBigInteger('visit_drug_id')->unique();
            // Copied from the prescription at dispense time so consumption
            // reports never need to join a core table.
            $table->string('drug_name', 200)->nullable();
            $table->foreignId('stock_id')->nullable()->constrained('pharmacy_stock')->nullOnDelete();
            $table->enum('status', ['prescribed', 'os'])->default('prescribed');
            $table->unsignedInteger('quantity_dispensed')->default(0);
            $table->unsignedBigInteger('dispensed_by')->nullable();
            $table->timestamp('dispensed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_dispensings');
    }
};

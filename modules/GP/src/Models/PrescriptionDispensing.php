<?php

namespace App\Modules\GP\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One prescription line's fulfilment. visit_id / visit_drug_id / dispensed_by
 * are core ids held as plain ints; drug_name is copied in at dispense time so
 * module reports never join core tables.
 */
class PrescriptionDispensing extends Model
{
    protected $fillable = [
        'visit_id', 'visit_drug_id', 'drug_name', 'stock_id', 'status',
        'quantity_dispensed', 'dispensed_by', 'dispensed_at',
    ];

    protected $casts = ['dispensed_at' => 'datetime'];

    public function stock()
    {
        return $this->belongsTo(PharmacyStock::class, 'stock_id');
    }
}

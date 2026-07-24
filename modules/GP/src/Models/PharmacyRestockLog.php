<?php

namespace App\Modules\GP\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PharmacyRestockLog extends Model
{
    protected $fillable = [
        'unit_view_id', 'stock_id', 'drug_name', 'action',
        'amount', 'expiry_date', 'notes', 'performed_by',
    ];

    protected $casts = ['expiry_date' => 'date'];

    public function stock()
    {
        return $this->belongsTo(PharmacyStock::class, 'stock_id');
    }

    /**
     * Display-only lookup of the performing user's name. Users are platform
     * infrastructure (auth), not another module's clinical data — the
     * API-only rule covers clinical records, not who pressed the button.
     */
    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}

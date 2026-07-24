<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ledger of migrations the installer ran for one module — a per-module view
 * of what Laravel's own `migrations` table recorded, kept so the admin detail
 * page can show install history without parsing the framework table.
 */
class ModuleMigration extends Model
{
    public $timestamps = false;

    protected $fillable = ['module_id', 'migration', 'batch', 'ran_at'];

    protected $casts = ['ran_at' => 'datetime'];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}

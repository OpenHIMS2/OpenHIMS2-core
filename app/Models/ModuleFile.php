<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One file the installer copied from a module package into the app. */
class ModuleFile extends Model
{
    public $timestamps = false;

    protected $fillable = ['module_id', 'source', 'target', 'copied_at'];

    protected $casts = ['copied_at' => 'datetime'];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}

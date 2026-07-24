<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UnitTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'description', 'module_id', 'capabilities', 'is_system'];

    protected $casts = [
        'is_system'    => 'boolean',
        'capabilities' => 'array',
    ];

    public function viewTemplates()
    {
        return $this->hasMany(ViewTemplate::class);
    }

    public function units()
    {
        return $this->hasMany(Unit::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * Whether units of this template use a given core feature (queue,
     * prescribing, bp_trends, inv_charts, pharmacy_dispense,
     * surgical_register). Replaces code-string checks like `code === 'GMC'`.
     */
    public function hasCapability(string $capability): bool
    {
        return in_array($capability, $this->capabilities ?? [], true);
    }

    /** Core-owned or provided by an enabled module. */
    public function isAvailable(): bool
    {
        return $this->module_id === null || ($this->module?->isEnabled() ?? false);
    }
}

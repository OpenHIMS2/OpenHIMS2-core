<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ViewTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'blade_path', 'unit_template_id', 'module_id', 'is_system'];

    protected $casts = ['is_system' => 'boolean'];

    public function unitTemplate()
    {
        return $this->belongsTo(UnitTemplate::class);
    }

    public function unitViews()
    {
        return $this->hasMany(UnitView::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    /** Core-owned or provided by an enabled module. */
    public function isAvailable(): bool
    {
        return $this->module_id === null || ($this->module?->isEnabled() ?? false);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TerminologyCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'code_system', 'module_id', 'is_system', 'sort_order'];
    protected $casts    = ['is_system' => 'boolean'];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function terms(): HasMany
    {
        return $this->hasMany(TerminologyTerm::class, 'category', 'slug');
    }

    /** Boxes with no bound system (durations, instructions, findings) stay free text. */
    public function isCoded(): bool
    {
        return $this->code_system !== null;
    }

    public function codeSystemLabel(): ?string
    {
        return $this->code_system
            ? config("terminology.systems.{$this->code_system}.label", $this->code_system)
            : null;
    }
}

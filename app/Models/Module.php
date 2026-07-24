<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An installed unit-template module. A row exists only after installation;
 * available-but-uninstalled modules live purely on disk (modules/<CODE>/).
 * Uninstall never deletes the row or its tables — status is flipped to
 * 'disabled' and everything is kept.
 */
class Module extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'version', 'manifest',
        'status', 'installed_at', 'installed_by', 'api_key_id',
    ];

    protected $casts = [
        'manifest'     => 'array',
        'installed_at' => 'datetime',
    ];

    public function isEnabled(): bool
    {
        return $this->status === 'enabled';
    }

    public function unitTemplates(): HasMany
    {
        return $this->hasMany(UnitTemplate::class);
    }

    public function viewTemplates(): HasMany
    {
        return $this->hasMany(ViewTemplate::class);
    }

    public function migrationsRan(): HasMany
    {
        return $this->hasMany(ModuleMigration::class);
    }

    public function filesCopied(): HasMany
    {
        return $this->hasMany(ModuleFile::class);
    }

    public function apiKey(): HasOne
    {
        return $this->hasOne(ApiKey::class);
    }

    public function installer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'installed_by');
    }
}

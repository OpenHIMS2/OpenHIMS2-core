<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A reusable clinical UI block, rendered in blades as <x-ohims.{slug} />.
 *
 * Core components (module_id NULL) are declared in config/components.php;
 * a module may ship its own through the `components` key of its manifest.
 * Disabling a component hides it from /admin/components and makes every call
 * site render nothing — it never removes the tag from the blade.
 */
class Component extends Model
{
    protected $fillable = [
        'code', 'slug', 'name', 'description', 'group', 'icon', 'accent',
        'view', 'version', 'props', 'requires', 'capabilities', 'routes',
        'module_id', 'status', 'is_system', 'sort_order',
    ];

    protected $casts = [
        'props'        => 'array',
        'requires'     => 'array',
        'capabilities' => 'array',
        'routes'       => 'array',
        'is_system'    => 'boolean',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(ComponentUsage::class);
    }

    public function isEnabled(): bool
    {
        return $this->status === 'enabled';
    }

    /** The blade tag a module author writes to call this component. */
    public function tag(): string
    {
        return 'x-ohims.' . $this->slug;
    }

    /** 'core' components ship with the GMC core and can never be uninstalled. */
    public function isCore(): bool
    {
        return $this->module_id === null;
    }

    public function ownerName(): string
    {
        return $this->module?->name ?? 'GMC Core';
    }

    /** Components this one cannot work without, resolved to rows. */
    public function dependencies()
    {
        return static::whereIn('code', $this->requires ?? [])->orderBy('sort_order')->get();
    }

    /** Components that declare this one in their `requires` list. */
    public function dependents()
    {
        return static::query()
            ->where('code', '!=', $this->code)
            ->get()
            ->filter(fn (self $c) => in_array($this->code, $c->requires ?? [], true))
            ->values();
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('status', 'enabled');
    }
}

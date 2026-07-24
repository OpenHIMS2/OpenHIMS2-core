<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One call site of a component, derived by scanning the blades.
 *
 * This table is rewritten wholesale by `php artisan components:sync` — editing
 * a row by hand is pointless, the next scan overwrites it. Add or remove a
 * `<x-ohims.* />` tag in a blade and re-scan instead.
 */
class ComponentUsage extends Model
{
    protected $fillable = [
        'component_id', 'module_code', 'module_name', 'view_name',
        'blade_path', 'short_code', 'box_label', 'terminology_category',
        'source_line',
    ];

    public function component(): BelongsTo
    {
        return $this->belongsTo(Component::class);
    }

    /** The terminology box this usage writes into, when it has one. */
    public function terminologyCategory(): ?TerminologyCategory
    {
        return $this->terminology_category
            ? TerminologyCategory::where('slug', $this->terminology_category)->first()
            : null;
    }
}

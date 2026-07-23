<?php

namespace App\Models\Concerns;

use App\Models\ConceptMapping;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Gives a local concept (a drug name, a terminology term) its standard codings.
 */
trait HasConceptMappings
{
    /**
     * A polymorphic relation has no foreign key, so the database cannot cascade
     * for us — a deleted drug would otherwise leave its codings behind, and the
     * next drug to take that id would inherit them.
     */
    protected static function bootHasConceptMappings(): void
    {
        static::deleting(function ($model) {
            $model->mappings()->delete();
        });
    }

    public function mappings(): MorphMany
    {
        return $this->morphMany(ConceptMapping::class, 'mappable');
    }

    /**
     * Attach a coding, or refresh the display of one already attached.
     *
     * Marking a coding primary demotes the others in the same system, so a
     * concept never ends up with two primaries — the mapping is what downstream
     * systems trust, and an ambiguous one is worse than none.
     */
    public function addMapping(string $system, string $code, ?string $display = null, bool $isPrimary = true): ConceptMapping
    {
        if ($isPrimary) {
            $this->mappings()->where('system', $system)->update(['is_primary' => false]);
        }

        return $this->mappings()->updateOrCreate(
            ['system' => $system, 'code' => $code],
            ['display' => $display, 'is_primary' => $isPrimary],
        );
    }

    /** The coding downstream systems should use for a given system. */
    public function primaryMapping(?string $system = null): ?ConceptMapping
    {
        return $this->mappings
            ->when($system, fn ($m) => $m->where('system', $system))
            ->firstWhere('is_primary', true);
    }

    public function isCoded(): bool
    {
        return $this->mappings->isNotEmpty();
    }

    /** All codings as a FHIR CodeableConcept. */
    public function toCodeableConcept(): array
    {
        return array_filter([
            'coding' => $this->mappings->map->toFhirCoding()->values()->all(),
            'text'   => $this->conceptText(),
        ]);
    }

    /** The local, human-entered wording this concept is known by. */
    abstract public function conceptText(): string;
}

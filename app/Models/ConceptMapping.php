<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A single standard coding bound to a local concept — the equivalent of one
 * FHIR Coding inside a CodeableConcept.
 */
class ConceptMapping extends Model
{
    protected $fillable = ['system', 'code', 'display', 'is_primary'];

    protected $casts = ['is_primary' => 'boolean'];

    public function mappable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Human label for the system, e.g. "ICD-10-CM". */
    public function systemLabel(): string
    {
        return config("terminology.systems.{$this->system}.label", $this->system);
    }

    /** Canonical FHIR system URI, for records leaving this system. */
    public function systemUri(): ?string
    {
        return config("terminology.systems.{$this->system}.uri");
    }

    /** This mapping shaped as a FHIR Coding. */
    public function toFhirCoding(): array
    {
        return array_filter([
            'system'  => $this->systemUri(),
            'code'    => $this->code,
            'display' => $this->display,
        ]);
    }
}

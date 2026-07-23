<?php

namespace App\Support\Fhir;

use App\Models\DrugName;
use App\Models\TerminologyTerm;

/**
 * Turns the free text stored on a visit ("Bronchial Asthma") back into a coded
 * FHIR CodeableConcept, by finding the terminology term it came from and reading
 * the mapping an admin bound to it.
 *
 * Clinical records store the wording, not a term id, so this is a lookup by text.
 * A term with no mapping still yields a CodeableConcept — one with `text` only.
 * That is valid FHIR and honest: it says "this is what was written, nobody has
 * told us what it means".
 */
class TerminologyCoder
{
    /** @var array<string, ?array> */
    private array $termCache = [];

    /** @var array<string, ?array> */
    private array $drugCache = [];

    /** A term from a terminology box, coded if the box is bound to a system. */
    public function term(string $category, ?string $text): ?array
    {
        if (! $text = trim((string) $text)) {
            return null;
        }

        $cacheKey = $category . '|' . mb_strtolower($text);

        return $this->termCache[$cacheKey] ??= $this->buildTerm($category, $text);
    }

    /** A drug name, coded to RxNorm if the admin has mapped it. */
    public function drug(?string $name): ?array
    {
        if (! $name = trim((string) $name)) {
            return null;
        }

        return $this->drugCache[mb_strtolower($name)] ??= $this->buildDrug($name);
    }

    /** @param  array<int, string>|null  $texts */
    public function terms(string $category, ?array $texts): array
    {
        return collect($texts ?? [])
            ->map(fn ($t) => $this->term($category, is_array($t) ? ($t['term'] ?? null) : $t))
            ->filter()
            ->values()
            ->all();
    }

    private function buildTerm(string $category, string $text): array
    {
        $term = TerminologyTerm::with('mappings')
            ->where('category', $category)
            ->where('term', $text)
            ->first();

        return self::concept($term?->mappings->all() ?? [], $text);
    }

    private function buildDrug(string $name): array
    {
        $drug = DrugName::with('mappings')->where('name', $name)->first();

        return self::concept($drug?->mappings->all() ?? [], $name);
    }

    /** @param  array<int, \App\Models\ConceptMapping>  $mappings */
    public static function concept(array $mappings, string $text): array
    {
        $codings = array_map(fn ($m) => $m->toFhirCoding(), $mappings);

        return array_filter([
            'coding' => $codings,
            'text'   => $text,
        ]);
    }

    /** A CodeableConcept for a code we know statically (e.g. a LOINC vital sign). */
    public static function loinc(string $code, string $display): array
    {
        return [
            'coding' => [['system' => 'http://loinc.org', 'code' => $code, 'display' => $display]],
            'text'   => $display,
        ];
    }
}

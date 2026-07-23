<?php

namespace App\Services\Terminology;

use App\Models\RxNormConcept;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * RxNorm lookups, served from the local mirror in `rxnorm_concepts`.
 *
 * See the rxnorm_concepts migration for why this is mirrored rather than
 * queried live.
 */
class RxNormLookup
{
    private const ALL_CONCEPTS_URL = 'https://rxnav.nlm.nih.gov/REST/allconcepts.json';

    /**
     * Ingredients, precise ingredients and brand names — the level we prescribe at.
     * RxNav wants these space-separated; a literal "+" arrives percent-encoded and
     * is rejected.
     */
    private const TTYS = 'IN PIN BN';

    /**
     * @return array<int, array{code: string, display: string, system: string, tty: string}>
     */
    public function search(string $query, int $limit = 15): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $escaped = addcslashes($query, '%_\\');

        return RxNormConcept::query()
            ->where('name', 'like', $escaped . '%')          // prefix matches first
            ->orderByRaw('CHAR_LENGTH(name)')                 // "metformin" before "metformin hydrochloride"
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->concat(
                // Fall back to contains-matches only if the prefix search is thin,
                // so a search for "cillin" still finds amoxicillin.
                RxNormConcept::query()
                    ->where('name', 'like', '%' . $escaped . '%')
                    ->where('name', 'not like', $escaped . '%')
                    ->orderByRaw('CHAR_LENGTH(name)')
                    ->limit($limit)
                    ->get()
            )
            ->take($limit)
            ->map(fn (RxNormConcept $c) => [
                'code'    => $c->rxcui,
                'display' => $c->name,
                'system'  => 'rxnorm',
                'tty'     => $c->tty,
            ])
            ->values()
            ->all();
    }

    public function isSynced(): bool
    {
        return RxNormConcept::exists();
    }

    public function count(): int
    {
        return RxNormConcept::count();
    }

    /**
     * Pull the full concept list from RxNav and replace the mirror.
     *
     * The swap happens in a transaction: a half-written drug dictionary is worse
     * than a stale one, so either the whole new list lands or the old one stays.
     *
     * @return int Number of concepts mirrored.
     */
    public function sync(): int
    {
        $response = Http::timeout(120)
            ->retry(2, 1000)
            ->get(self::ALL_CONCEPTS_URL, ['tty' => self::TTYS]);

        $response->throw();

        $concepts = $response->json('minConceptGroup.minConcept') ?? [];

        if ($concepts === []) {
            throw new \RuntimeException('RxNav returned no concepts — refusing to wipe the local mirror.');
        }

        $now = now();

        $rows = collect($concepts)
            ->map(fn (array $c) => [
                'rxcui'      => $c['rxcui'],
                'name'       => $c['name'],
                'tty'        => $c['tty'],
                'created_at' => $now,
                'updated_at' => $now,
            ])
            // RxNav can list one RXCUI under several TTYs; the primary key forbids that.
            ->unique('rxcui')
            ->values();

        DB::transaction(function () use ($rows) {
            RxNormConcept::query()->delete();

            foreach ($rows->chunk(1000) as $chunk) {
                RxNormConcept::insert($chunk->all());
            }
        });

        return $rows->count();
    }
}

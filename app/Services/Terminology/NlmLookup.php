<?php

namespace App\Services\Terminology;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Live lookups against the NLM Clinical Table Search Service (ICD-10-CM, LOINC).
 *
 * Unlike RxNav this API is built for type-ahead, so it is queried live and only
 * cached. If it cannot be reached the lookup returns nothing rather than
 * throwing: a terminology server being down must not stop an admin adding a
 * term, it only means the term is saved uncoded.
 */
class NlmLookup
{
    private const BASE_URL = 'https://clinicaltables.nlm.nih.gov/api';

    /**
     * @return array<int, array{code: string, display: string, system: string}>
     */
    public function search(string $system, string $query, int $limit = 15): array
    {
        $config = config("terminology.systems.{$system}");

        if (! $config || ($config['driver'] ?? null) !== 'nlm') {
            throw new \InvalidArgumentException("'{$system}' is not an NLM-backed code system.");
        }

        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $key = "terminology:{$system}:" . md5(mb_strtolower($query)) . ":{$limit}";

        return Cache::remember($key, config('terminology.cache_ttl'), function () use ($config, $system, $query, $limit) {
            try {
                $response = Http::timeout(config('terminology.timeout'))
                    ->get(self::BASE_URL . "/{$config['endpoint']}/v3/search", [
                        'terms'   => $query,
                        'sf'      => $config['sf'],
                        'df'      => $config['df'],
                        'maxList' => $limit,
                    ]);

                if ($response->failed()) {
                    Log::warning("NLM lookup for {$system} failed", ['status' => $response->status()]);

                    return [];
                }

                // Response is a positional array:
                //   [total, [codes], null, [[display fields...], ...]]
                $rows = $response->json()[3] ?? [];

                return collect($rows)
                    ->filter(fn ($row) => is_array($row) && count($row) >= 2)
                    ->map(fn (array $row) => [
                        'code'    => (string) $row[0],
                        'display' => (string) $row[1],
                        'system'  => $system,
                    ])
                    ->values()
                    ->all();
            } catch (\Throwable $e) {
                Log::warning("NLM lookup for {$system} errored", ['message' => $e->getMessage()]);

                return [];
            }
        });
    }
}

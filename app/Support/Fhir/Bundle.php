<?php

namespace App\Support\Fhir;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/**
 * A FHIR searchset Bundle — the envelope every search returns.
 *
 * @see https://hl7.org/fhir/R4/bundle.html
 */
class Bundle
{
    /**
     * @param  LengthAwarePaginator  $page     the matching records
     * @param  callable              $toFhir   maps one record to a FHIR resource
     */
    public static function searchset(LengthAwarePaginator $page, callable $toFhir, string $selfUrl): JsonResponse
    {
        $entries = collect($page->items())->map(function ($model) use ($toFhir) {
            $resource = $toFhir($model);

            return [
                'fullUrl'  => url("/fhir/{$resource['resourceType']}/{$resource['id']}"),
                'resource' => $resource,
                'search'   => ['mode' => 'match'],
            ];
        })->values()->all();

        return response()->json([
            'resourceType' => 'Bundle',
            'type'         => 'searchset',
            // The client needs the true total to know whether to keep paging;
            // it is not the number of entries in this page.
            'total'        => $page->total(),
            'link'         => self::links($page, $selfUrl),
            'entry'        => $entries,
        ], 200, ['Content-Type' => 'application/fhir+json']);
    }

    /** A Bundle of already-built resources, used by Patient/$everything. */
    public static function collection(array $resources): JsonResponse
    {
        return response()->json([
            'resourceType' => 'Bundle',
            'type'         => 'searchset',
            'total'        => count($resources),
            'entry'        => array_map(fn (array $r) => [
                'fullUrl'  => url("/fhir/{$r['resourceType']}/{$r['id']}"),
                'resource' => $r,
            ], $resources),
        ], 200, ['Content-Type' => 'application/fhir+json']);
    }

    private static function links(LengthAwarePaginator $page, string $selfUrl): array
    {
        $links = [['relation' => 'self', 'url' => $selfUrl]];

        if ($page->hasMorePages()) {
            $links[] = ['relation' => 'next', 'url' => $page->nextPageUrl()];
        }

        if ($page->currentPage() > 1) {
            $links[] = ['relation' => 'previous', 'url' => $page->previousPageUrl()];
        }

        return $links;
    }
}

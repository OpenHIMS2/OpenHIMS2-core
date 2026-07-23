<?php

namespace App\Support\Fhir;

use Illuminate\Http\JsonResponse;

/**
 * FHIR's error resource. Every failure this API returns is one of these, so a
 * client never has to parse an HTML error page to find out what went wrong.
 *
 * @see https://hl7.org/fhir/R4/operationoutcome.html
 */
class OperationOutcome
{
    public static function error(int $status, string $code, string $message, string $severity = 'error'): JsonResponse
    {
        return response()->json([
            'resourceType' => 'OperationOutcome',
            'issue'        => [[
                'severity'    => $severity,
                'code'        => $code,
                'diagnostics' => $message,
            ]],
        ], $status, ['Content-Type' => 'application/fhir+json']);
    }

    public static function notFound(string $type, string $id): JsonResponse
    {
        return self::error(404, 'not-found', "{$type}/{$id} was not found.");
    }
}

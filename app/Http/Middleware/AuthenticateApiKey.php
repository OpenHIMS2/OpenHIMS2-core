<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Support\Fhir\OperationOutcome;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates a FHIR request with an API key and checks it carries the scope
 * the route needs: `->middleware('apikey:patient.read')`.
 *
 * Failures are returned as a FHIR OperationOutcome, not Laravel's HTML error
 * page — the caller is a machine that only speaks FHIR.
 */
class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next, ?string $scope = null): Response
    {
        $plain = $this->extractKey($request);

        if (! $plain) {
            return OperationOutcome::error(401, 'login', 'No API key supplied. Send it as "Authorization: Bearer <key>".');
        }

        $key = ApiKey::findByPlaintext($plain);

        if (! $key) {
            return OperationOutcome::error(401, 'security', 'The API key is not valid.');
        }

        if ($key->isRevoked()) {
            return OperationOutcome::error(401, 'security', 'This API key has been revoked.');
        }

        if ($key->isExpired()) {
            return OperationOutcome::error(401, 'expired', 'This API key expired on ' . $key->expires_at->toDateString() . '.');
        }

        if ($scope && ! $key->hasScope($scope)) {
            return OperationOutcome::error(403, 'forbidden', "This API key does not hold the '{$scope}' scope.");
        }

        // Cheap enough to write on every call, and it is the only way an admin can
        // tell a live integration from a forgotten key.
        $key->forceFill(['last_used_at' => now()])->saveQuietly();

        $request->attributes->set('api_key', $key);

        return $next($request);
    }

    private function extractKey(Request $request): ?string
    {
        // Bearer is what FHIR clients (and OpenMRS's FHIR module) send by default.
        if ($bearer = $request->bearerToken()) {
            return $bearer;
        }

        // X-API-Key is easier for the simpler PHP/MySQL systems, HHIMS included.
        return $request->header('X-API-Key');
    }
}

<?php

namespace App\Http\Controllers\ModuleApi;

use App\Http\Controllers\Controller;
use App\Services\ModuleApi\ModuleApiClient;
use App\Services\ModuleApi\ModuleApiRegistry;
use App\Services\ModuleApi\ModuleUnavailableException;
use App\Services\Modules\ModuleRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * HTTP face of the inter-module API: /api/modules/{module}/{endpoint}.
 * The same registry the in-process client dispatches through, so a call over
 * the wire and a call in-process are the same call. Authenticated by the
 * `apikey` middleware; the per-endpoint scope is resolved here because the
 * scope lives in the endpoint definition, not the route.
 */
class GatewayController extends Controller
{
    public function __construct(
        private ModuleApiRegistry $registry,
        private ModuleApiClient $client,
        private ModuleRegistry $modules,
    ) {
    }

    public function __invoke(Request $request, string $module, string $endpoint): JsonResponse
    {
        $definition = $this->registry->get($module, $endpoint);

        if (! $definition || ! $this->modules->enabled($module)) {
            return $this->error(404, "Unknown endpoint '{$module}/{$endpoint}'.");
        }

        if (strtoupper($definition['method'] ?? 'GET') !== $request->method()) {
            return $this->error(405, "Endpoint '{$module}/{$endpoint}' expects {$definition['method']}.");
        }

        $key = $request->attributes->get('api_key');

        if (($definition['scope'] ?? null) && $key && ! $key->hasScope($definition['scope'])) {
            return $this->error(403, "This API key does not hold the '{$definition['scope']}' scope.");
        }

        try {
            return response()->json($this->client->call($module, $endpoint, $request->all()));
        } catch (ModuleUnavailableException $e) {
            return $this->error(404, $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return $this->error(500, 'The module endpoint failed.');
        }
    }

    private function error(int $status, string $message): JsonResponse
    {
        return response()->json(['error' => ['status' => $status, 'message' => $message]], $status);
    }
}

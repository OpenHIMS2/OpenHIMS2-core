<?php

namespace App\Services\ModuleApi;

use App\Services\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * How one module (or the core) calls another. Every call is a named endpoint
 * from the ModuleApiRegistry; only serializable arrays cross the boundary.
 *
 * driver internal — invoke the registered handler in-process (default; an
 *   HTTP self-call on a single XAMPP worker would deadlock).
 * driver http — send the identical call to /api/modules/{module}/{endpoint}
 *   on `modules.api_base`, authenticated with the service key. Same contract,
 *   so splitting modules onto another server is a config change.
 */
class ModuleApiClient
{
    public function __construct(
        private ModuleApiRegistry $registry,
        private ModuleRegistry $modules,
    ) {
    }

    /**
     * @throws ModuleUnavailableException when the module is absent/disabled
     *   or does not offer the endpoint.
     */
    public function call(string $module, string $endpoint, array $params = []): array
    {
        if (! $this->modules->enabled($module)) {
            throw new ModuleUnavailableException("Module '{$module}' is not installed or is disabled.");
        }

        if (config('modules.api_driver') === 'http') {
            return $this->callHttp($module, $endpoint, $params);
        }

        $definition = $this->registry->get($module, $endpoint);

        if (! $definition) {
            throw new ModuleUnavailableException("Module '{$module}' does not offer endpoint '{$endpoint}'.");
        }

        [$class, $method] = $this->resolveHandler($definition['handler']);

        $result = app($class)->{$method}($params);

        if (! is_array($result)) {
            throw new \UnexpectedValueException("Handler for {$module}:{$endpoint} must return an array.");
        }

        return $result;
    }

    /**
     * Fail-soft variant: null instead of an exception, in the spirit of
     * NlmLookup — an absent pharmacy module must not break a doctor's page.
     */
    public function callSoft(string $module, string $endpoint, array $params = []): ?array
    {
        try {
            return $this->call($module, $endpoint, $params);
        } catch (ModuleUnavailableException $e) {
            return null;
        } catch (\Throwable $e) {
            Log::warning("Module API call {$module}:{$endpoint} failed: {$e->getMessage()}");

            return null;
        }
    }

    private function callHttp(string $module, string $endpoint, array $params): array
    {
        $definition = $this->registry->get($module, $endpoint);
        $method     = strtolower($definition['method'] ?? 'GET') === 'post' ? 'post' : 'get';
        $url        = rtrim(config('modules.api_base'), '/') . "/api/modules/{$module}/{$endpoint}";

        $response = Http::timeout(10)
            ->withHeaders(['X-API-Key' => config('modules.service_key')])
            ->{$method}($url, $params);

        if ($response->status() === 404 || $response->status() === 403) {
            throw new ModuleUnavailableException("HTTP module call {$module}:{$endpoint} rejected ({$response->status()}).");
        }

        $response->throw();

        return $response->json() ?? [];
    }

    /** Handlers are [Class::class, 'method'] in config or "Class@method" in manifests. */
    private function resolveHandler(mixed $handler): array
    {
        if (is_array($handler)) {
            return $handler;
        }

        if (is_string($handler) && str_contains($handler, '@')) {
            return explode('@', $handler, 2);
        }

        throw new \InvalidArgumentException('Module API handler must be [Class, method] or "Class@method".');
    }
}

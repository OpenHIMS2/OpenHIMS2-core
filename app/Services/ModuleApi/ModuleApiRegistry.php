<?php

namespace App\Services\ModuleApi;

/**
 * The named API surface between modules: "gp:stock.availability" maps to a
 * handler, an HTTP method and a scope. Core endpoints come from
 * config/modules.php; module endpoints from each installed manifest.
 * Both the in-process client and the HTTP gateway resolve calls here, so a
 * call means the same thing whichever transport carries it.
 */
class ModuleApiRegistry
{
    /** @var array<string, array<string, array{method: string, handler: mixed, scope: ?string}>> */
    private array $endpoints = [];

    public function register(string $module, string $endpoint, array $definition): void
    {
        $this->endpoints[strtolower($module)][$endpoint] = $definition + ['scope' => null];
    }

    public function registerMany(string $module, array $endpoints): void
    {
        foreach ($endpoints as $name => $definition) {
            $this->register($module, $name, $definition);
        }
    }

    public function get(string $module, string $endpoint): ?array
    {
        return $this->endpoints[strtolower($module)][$endpoint] ?? null;
    }

    /** @return array<string, array> endpoints of one module */
    public function forModule(string $module): array
    {
        return $this->endpoints[strtolower($module)] ?? [];
    }

    public function all(): array
    {
        return $this->endpoints;
    }
}

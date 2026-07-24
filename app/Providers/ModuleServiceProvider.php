<?php

namespace App\Providers;

use App\Services\ModuleApi\ModuleApiClient;
use App\Services\ModuleApi\ModuleApiRegistry;
use App\Services\Modules\ModuleInstaller;
use App\Services\Modules\ModuleRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Boots the module system: registers the API surface (core endpoints from
 * config, module endpoints from installed manifests), loads each enabled
 * module's routes, and publishes module extension points (reports, FHIR
 * mappers) into runtime config.
 *
 * Route registration is DB-conditional, so `route:cache` must not be used on
 * this deployment — the installer runs `route:clear` after every change.
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class);
        $this->app->singleton(ModuleApiRegistry::class);
        $this->app->singleton(ModuleApiClient::class);
        $this->app->singleton(ModuleInstaller::class);
    }

    public function boot(): void
    {
        $apiRegistry = $this->app->make(ModuleApiRegistry::class);
        $apiRegistry->registerMany('core', config('modules.core_endpoints', []));

        $modules = $this->app->make(ModuleRegistry::class);

        $reports       = [];
        $fhirResources = [];

        foreach ($modules->installed() as $module) {
            if (! $module->isEnabled()) {
                continue;
            }

            $manifest = $module->manifest ?? [];
            $code     = strtolower($module->code);

            foreach ($manifest['api']['endpoints'] ?? [] as $endpoint) {
                $apiRegistry->register($code, $endpoint['name'], [
                    'method'  => $endpoint['method'] ?? 'GET',
                    'handler' => $endpoint['handler'],
                    'scope'   => $endpoint['scope'] ?? null,
                ]);
            }

            // The routes file declares its own groups (clinical pages, report
            // prints, ...), each guarded by module.enabled:{code}.
            $routesFile = base_path("routes/modules/{$code}.php");
            if (File::exists($routesFile)) {
                require $routesFile;
            }

            foreach ($manifest['reports'] ?? [] as $report) {
                $reports[] = $report + ['module' => $code];
            }

            foreach ($manifest['fhir']['resources'] ?? [] as $resource => $mapper) {
                $fhirResources[$resource] = ['mapper' => $mapper, 'module' => $code];
            }
        }

        // Extension points for the reports page and the FHIR layer — read via
        // config('modules.runtime.*') so consumers need no module plumbing.
        config([
            'modules.runtime.reports'        => $reports,
            'modules.runtime.fhir_resources' => $fhirResources,
        ]);

        View::share('enabledModules', $modules->enabledCodes());
    }
}

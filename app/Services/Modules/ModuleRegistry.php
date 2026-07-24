<?php

namespace App\Services\Modules;

use App\Models\Module;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Discovers module packages on disk (modules/<CODE>/module.json) and merges
 * them with the installed state in the `modules` table. A package with no DB
 * row is "available"; a row with no package is flagged missing_package.
 */
class ModuleRegistry
{
    public const CACHE_KEY = 'modules.enabled';

    /** @var array<string, string>|null package dir per module code, filled by the scan */
    private ?array $dirs = null;

    /**
     * Every module the system knows about, keyed by code:
     * ['code','name','version','description','manifest','status','module',
     *  'installed_version','version_drift','missing_package']
     * status: available | enabled | disabled
     */
    public function all(): array
    {
        $entries = [];

        foreach ($this->packageManifests() as $code => $manifest) {
            $entries[$code] = [
                'code'              => $code,
                'name'              => $manifest['name'] ?? $code,
                'version'           => $manifest['version'] ?? '0.0.0',
                'description'       => $manifest['description'] ?? '',
                'manifest'          => $manifest,
                'status'            => 'available',
                'module'            => null,
                'installed_version' => null,
                'version_drift'     => false,
                'missing_package'   => false,
            ];
        }

        foreach ($this->installed() as $module) {
            $code = $module->code;

            if (! isset($entries[$code])) {
                $entries[$code] = [
                    'code'            => $code,
                    'name'            => $module->name,
                    'version'         => $module->version,
                    'description'     => $module->description ?? '',
                    'manifest'        => $module->manifest,
                    'missing_package' => true,
                    'version_drift'   => false,
                ];
            }

            $entries[$code]['status']            = $module->status;
            $entries[$code]['module']            = $module;
            $entries[$code]['installed_version'] = $module->version;
            $entries[$code]['version_drift']     = isset($entries[$code]['manifest']['version'])
                && $module->version !== $entries[$code]['manifest']['version']
                && ! ($entries[$code]['missing_package'] ?? false);
        }

        ksort($entries);

        return $entries;
    }

    public function find(string $code): ?array
    {
        return $this->all()[strtolower($code)] ?? null;
    }

    /** The package manifest as it exists on disk, or null. */
    public function manifest(string $code): ?array
    {
        return $this->packageManifests()[strtolower($code)] ?? null;
    }

    public function packagePath(string $code, string $relative = ''): string
    {
        $this->packageManifests();

        $path = $this->dirs[strtolower($code)]
            ?? config('modules.path') . DIRECTORY_SEPARATOR . strtoupper($code);

        return $relative === '' ? $path : $path . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    }

    /** Is this module installed and enabled? ('core' is always enabled.) */
    public function enabled(string $code): bool
    {
        return $code === 'core' || in_array(strtolower($code), $this->enabledCodes(), true);
    }

    /** Lowercased codes of enabled modules; safe to call before migrations ran. */
    public function enabledCodes(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 300, function () {
                if (! Schema::hasTable('modules')) {
                    return [];
                }

                return Module::where('status', 'enabled')
                    ->pluck('code')
                    ->map(fn ($c) => strtolower($c))
                    ->all();
            });
        } catch (\Throwable $e) {
            // No database yet (fresh checkout, artisan key:generate, ...) —
            // behave as if nothing is installed rather than blowing up boot.
            return [];
        }
    }

    public function bustCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return \Illuminate\Support\Collection<int, Module> */
    public function installed()
    {
        try {
            if (! Schema::hasTable('modules')) {
                return collect();
            }

            return Module::orderBy('code')->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /** @return array<string, array> manifests keyed by lowercase module code */
    private function packageManifests(): array
    {
        $manifests  = [];
        $this->dirs = [];
        $base       = config('modules.path');

        if (! File::isDirectory($base)) {
            return $manifests;
        }

        foreach (File::directories($base) as $dir) {
            $file = $dir . DIRECTORY_SEPARATOR . 'module.json';

            if (! File::exists($file)) {
                continue;
            }

            $manifest = json_decode(File::get($file), true);

            if (! is_array($manifest) || ! $this->validManifest($manifest)) {
                Log::warning("Module package at {$dir} has an invalid module.json — skipped.");
                continue;
            }

            $code                    = strtolower($manifest['code']);
            $manifests[$code]        = $manifest;
            $this->dirs[$code]       = $dir;
        }

        return $manifests;
    }

    /** Minimum a manifest must declare before the installer will touch it. */
    private function validManifest(array $manifest): bool
    {
        return isset($manifest['code'], $manifest['name'], $manifest['version'])
            && isset($manifest['unit_template']['code'], $manifest['unit_template']['name'])
            && is_array($manifest['view_templates'] ?? null);
    }
}

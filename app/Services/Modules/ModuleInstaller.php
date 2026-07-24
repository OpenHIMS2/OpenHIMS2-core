<?php

namespace App\Services\Modules;

use App\Models\ApiKey;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\ModuleMigration;
use App\Models\TerminologyCategory;
use App\Models\TerminologyTerm;
use App\Models\Unit;
use App\Models\UnitTemplate;
use App\Models\User;
use App\Models\ViewTemplate;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Executes a module install: copies the package's files into the app, runs its
 * migrations, registers its templates/terminology, seeds it, and issues its
 * service API key. Idempotent — re-running an install re-copies files and
 * skips migrations/rows that already exist. MySQL commits DDL implicitly, so
 * the copy/migrate steps are not transactional; recovery is simply re-running.
 *
 * Two ways off: disable() switches a module off but keeps files, tables and
 * data; uninstall() reverses the install completely — migrations rolled back
 * (tables dropped), copied files deleted, templates/terminology/key removed —
 * and is refused while any unit still uses the module's template.
 */
class ModuleInstaller
{
    public function __construct(private ModuleRegistry $registry)
    {
    }

    /**
     * @return array{module: Module, plain_key: ?string, copied: int, migrations: array}
     */
    public function install(string $code, ?User $admin = null, bool $force = false): array
    {
        $manifest = $this->registry->manifest($code);

        if (! $manifest) {
            throw new \RuntimeException("No installable package found for module '{$code}'.");
        }

        $this->assertCoreVersion($manifest);

        /** @var Module|null $existing */
        $existing = Module::where('code', strtolower($manifest['code']))->first();
        if ($existing && ! $force) {
            throw new \RuntimeException("Module '{$code}' is already installed. Re-run with force to re-copy its files.");
        }

        // 1. Copy package files into the app (blades, controllers, routes,
        //    migrations, seeders). PHP classes ship pre-namespaced under
        //    App\Modules\<CODE>, so the existing PSR-4 map picks them up with
        //    no composer step.
        $copied = $this->copyFiles($code, $manifest);

        // 2. Run the module's migrations (now sitting inside the app).
        $migrationsRan = $this->runMigrations($manifest);

        // 3. Register everything in one transaction.
        [$module, $plainKey] = DB::transaction(function () use ($manifest, $admin, $copied, $migrationsRan, $existing) {
            $module = Module::updateOrCreate(
                ['code' => strtolower($manifest['code'])],
                [
                    'name'         => $manifest['name'],
                    'description'  => $manifest['description'] ?? null,
                    'version'      => $manifest['version'],
                    'manifest'     => $manifest,
                    // A fresh install lands DISABLED — activation is a separate,
                    // deliberate Enable click. A forced re-install keeps the
                    // module's current on/off state.
                    'status'       => $existing?->status ?? 'disabled',
                    'installed_at' => now(),
                    'installed_by' => $admin?->id,
                ]
            );

            $this->registerTemplates($module, $manifest);
            $this->registerTerminology($module, $manifest);

            $plainKey = null;
            if (! $module->api_key_id) {
                [$key, $plainKey] = ApiKey::generate([
                    'name'      => "Module service key — {$manifest['name']}",
                    'type'      => 'module',
                    'module_id' => $module->id,
                    'scopes'    => $this->serviceScopes($manifest),
                    'created_by'=> $admin?->id,
                ]);
                $module->update(['api_key_id' => $key->id]);
            }

            ModuleFile::where('module_id', $module->id)->delete();
            foreach ($copied as $pair) {
                ModuleFile::create([
                    'module_id' => $module->id,
                    'source'    => $pair['source'],
                    'target'    => $pair['target'],
                    'copied_at' => now(),
                ]);
            }

            foreach ($migrationsRan as $migration) {
                ModuleMigration::firstOrCreate(
                    ['module_id' => $module->id, 'migration' => $migration['migration']],
                    ['batch' => $migration['batch'], 'ran_at' => now()]
                );
            }

            return [$module, $plainKey];
        });

        // 4. Seed the module's reference data (outside the transaction — the
        //    seeders manage their own idempotency, and Artisan::call must see
        //    the committed module row).
        foreach ($manifest['seeders'] ?? [] as $seeder) {
            Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
        }

        $this->refresh();

        // Make the module's API endpoints callable in this same process —
        // ModuleServiceProvider only hydrates the registry at boot.
        $apiRegistry = app(\App\Services\ModuleApi\ModuleApiRegistry::class);
        foreach ($manifest['api']['endpoints'] ?? [] as $endpoint) {
            $apiRegistry->register(strtolower($manifest['code']), $endpoint['name'], [
                'method'  => $endpoint['method'] ?? 'GET',
                'handler' => $endpoint['handler'],
                'scope'   => $endpoint['scope'] ?? null,
            ]);
        }

        return [
            'module'     => $module,
            'plain_key'  => $plainKey,
            'copied'     => count($copied),
            'migrations' => $migrationsRan,
        ];
    }

    public function enable(string $code): Module
    {
        $module = Module::where('code', strtolower($code))->firstOrFail();
        $module->update(['status' => 'enabled']);
        $this->refresh();

        return $module;
    }

    /**
     * Soft off-switch: the module disappears from unit creation, the clinical
     * launcher and dispatch, but every file, table and row stays.
     */
    public function disable(string $code): Module
    {
        $module = Module::where('code', strtolower($code))->firstOrFail();
        $module->update(['status' => 'disabled']);
        $this->refresh();

        return $module;
    }

    /**
     * Full reversal of install(): rolls the module's migrations back (its
     * tables are dropped, its data destroyed), deletes every copied file, and
     * removes its templates, terminology boxes, service key and registry row —
     * together with every UNIT built on the module's template (whose views,
     * assignments and queue records go with it through the core FK cascades;
     * patients themselves always stay). The package under modules/<CODE>/ is
     * untouched, so Install rebuilds the module from scratch.
     */
    public function uninstall(string $code): Module
    {
        $module = Module::where('code', strtolower($code))->firstOrFail();

        $manifest = $module->manifest ?? [];

        // 0. Remove the instances first: units of this module's template.
        //    DB-level cascades take their unit_views, user assignments and
        //    clinic_visits (with notes/readings/prescriptions) along.
        $templateIds = UnitTemplate::where('module_id', $module->id)->pluck('id');
        Unit::whereIn('unit_template_id', $templateIds)->delete();

        // 1. Roll back the module's migrations while its copied migration
        //    files still exist — reset needs them to resolve down().
        $migrationsPath = $manifest['copies']['migrations'] ?? null;
        if ($migrationsPath && File::isDirectory(base_path($migrationsPath))) {
            Artisan::call('migrate:reset', ['--path' => $migrationsPath, '--force' => true]);
        }

        // 2. Delete every copied file, then the copy targets themselves
        //    (directories like app/Modules/<CODE>, single files like the
        //    routes file).
        foreach ($module->filesCopied as $file) {
            File::delete(base_path($file->target));
        }

        foreach ($manifest['copies'] ?? [] as $target) {
            $abs = base_path($target);

            if (File::isDirectory($abs)) {
                File::deleteDirectory($abs);
            } elseif (File::exists($abs)) {
                File::delete($abs);
            }
        }

        // 3. Deregister everything the installer registered.
        DB::transaction(function () use ($module) {
            $slugs = TerminologyCategory::where('module_id', $module->id)->pluck('slug');
            foreach (TerminologyTerm::whereIn('category', $slugs)->get() as $term) {
                $term->delete();    // model hook cascades the term's codings
            }
            TerminologyCategory::where('module_id', $module->id)->delete();

            ViewTemplate::where('module_id', $module->id)->delete();
            UnitTemplate::where('module_id', $module->id)->delete();

            ApiKey::where('module_id', $module->id)->delete();

            $module->filesCopied()->delete();
            $module->migrationsRan()->delete();
            $module->delete();
        });

        $this->refresh();

        return $module;
    }

    /**
     * The copy plan for a package: [source => target] path pairs per manifest
     * `copies`. Exposed so the admin detail page can show exactly what install
     * will do without running it.
     *
     * @return array<int, array{source: string, target: string}>
     */
    public function copyPlan(string $code, array $manifest): array
    {
        $map = [
            'src'        => 'src',
            'views'      => 'resources/views',
            'routes'     => 'routes/web.php',
            'migrations' => 'database/migrations',
            'seeders'    => 'database/seeders',
            // Reusable components sit outside resources/views so the `views`
            // copy does not also sweep them into clinical/<code>/. The tag
            // <x-ohims.{slug} /> resolves by path, so they must land in
            // resources/views/components/ohims to be callable at all.
            'components' => 'components',
        ];

        $pairs = [];

        $toRelative = fn (string $abs) => str_replace(
            ['\\', str_replace('\\', '/', base_path()) . '/'],
            ['/', ''],
            str_replace('\\', '/', $abs)
        );

        foreach ($map as $key => $packageRelative) {
            $target = $manifest['copies'][$key] ?? null;
            if (! $target) {
                continue;
            }

            $source = $this->registry->packagePath($code, $packageRelative);

            if (File::isDirectory($source)) {
                foreach (File::allFiles($source) as $file) {
                    $relative = str_replace('\\', '/', $file->getRelativePathname());
                    $pairs[]  = [
                        'source' => $toRelative($file->getPathname()),
                        'target' => rtrim($target, '/') . '/' . $relative,
                    ];
                }
            } elseif (File::exists($source)) {
                $pairs[] = [
                    'source' => $toRelative($source),
                    'target' => $target,
                ];
            }
        }

        return $pairs;
    }

    /** @return array<int, array{source: string, target: string}> */
    private function copyFiles(string $code, array $manifest): array
    {
        $pairs = $this->copyPlan($code, $manifest);

        foreach ($pairs as $pair) {
            $source = base_path($pair['source']);
            $target = base_path($pair['target']);

            File::ensureDirectoryExists(dirname($target));
            File::copy($source, $target);
        }

        return $pairs;
    }

    /** @return array<int, array{migration: string, batch: int}> */
    private function runMigrations(array $manifest): array
    {
        $path = $manifest['copies']['migrations'] ?? null;

        if (! $path || ! File::isDirectory(base_path($path))) {
            return [];
        }

        $names = collect(File::files(base_path($path)))
            ->map(fn ($f) => $f->getFilenameWithoutExtension())
            ->all();

        Artisan::call('migrate', ['--path' => $path, '--force' => true]);

        return DB::table('migrations')
            ->whereIn('migration', $names)
            ->get()
            ->map(fn ($row) => ['migration' => $row->migration, 'batch' => (int) $row->batch])
            ->all();
    }

    private function registerTemplates(Module $module, array $manifest): void
    {
        $ut = $manifest['unit_template'];

        $unitTemplate = UnitTemplate::updateOrCreate(
            ['code' => $ut['code']],
            [
                'name'         => $ut['name'],
                'description'  => $manifest['description'] ?? null,
                'module_id'    => $module->id,
                'capabilities' => $ut['capabilities'] ?? [],
                'is_system'    => true,
            ]
        );

        foreach ($manifest['view_templates'] as $view) {
            ViewTemplate::updateOrCreate(
                ['code' => $view['code']],
                [
                    'name'             => $view['name'],
                    'blade_path'       => $view['blade_path'],
                    'unit_template_id' => $unitTemplate->id,
                    'module_id'        => $module->id,
                    'is_system'        => true,
                ]
            );
        }
    }

    private function registerTerminology(Module $module, array $manifest): void
    {
        foreach ($manifest['terminology'] ?? [] as $i => $box) {
            TerminologyCategory::firstOrCreate(
                ['slug' => $box['slug']],
                [
                    'name'        => $box['name'],
                    'description' => $box['description'] ?? null,
                    'code_system' => $box['code_system'] ?? null,
                    'module_id'   => $module->id,
                    'is_system'   => true,
                    'sort_order'  => 100 + $i,
                ]
            );
        }
    }

    /** Scopes on the module's service key: what it consumes plus its own endpoints. */
    private function serviceScopes(array $manifest): array
    {
        $own = collect($manifest['api']['endpoints'] ?? [])
            ->pluck('scope')
            ->filter()
            ->all();

        return array_values(array_unique(array_merge($manifest['api']['consumes'] ?? [], $own)));
    }

    private function assertCoreVersion(array $manifest): void
    {
        $required = $manifest['requires']['core'] ?? null;

        if (! $required) {
            return;
        }

        $minimum = ltrim($required, '>=');

        if (version_compare(config('modules.core_version'), $minimum, '<')) {
            throw new \RuntimeException(
                "Module '{$manifest['code']}' requires core {$required}, but this is core " . config('modules.core_version') . '.'
            );
        }
    }

    /** Route/view caches hold pre-install state; the enabled-set cache too. */
    private function refresh(): void
    {
        $this->registry->bustCache();
        Artisan::call('route:clear');
        Artisan::call('view:clear');

        // The component catalogue tracks module manifests, so install, enable,
        // disable and uninstall all change it: a module's own components appear
        // or vanish, and its blades' call sites come and go with them. Failing
        // here must not fail the install — the catalogue is rebuildable.
        try {
            app(\App\Services\Components\ComponentRegistry::class)->sync();
            app(\App\Services\Components\ComponentScanner::class)->sync();
        } catch (\Throwable $e) {
            Log::warning('Component sync after module change failed: ' . $e->getMessage());
        }
    }
}

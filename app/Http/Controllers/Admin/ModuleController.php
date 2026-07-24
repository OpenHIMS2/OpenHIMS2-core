<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Modules\ModuleInstaller;
use App\Services\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * The admin face of the module system: cards for every discovered package,
 * and a detail page that shows the complete code an install will execute —
 * migrations, seeders, blades, routes, controllers — before it runs.
 */
class ModuleController extends Controller
{
    public function __construct(
        private ModuleRegistry $registry,
        private ModuleInstaller $installer,
    ) {
    }

    public function index()
    {
        return view('admin.modules.index', [
            'modules'     => $this->registry->all(),
            'coreVersion' => config('modules.core_version'),
        ]);
    }

    public function show(string $code)
    {
        $entry = $this->registry->all()[$code] ?? null;

        abort_unless($entry, 404);

        $manifest = $entry['manifest'] ?? [];

        return view('admin.modules.show', [
            'entry'    => $entry,
            'code'     => $code,
            'manifest' => $manifest,
            'files'    => $entry['missing_package'] ?? false ? [] : $this->packageSources($code),
            'copyPlan' => ($entry['missing_package'] ?? false) || ! $manifest
                ? []
                : $this->installer->copyPlan($code, $manifest),
            'module'   => $entry['module'],
        ]);
    }

    public function install(string $code)
    {
        try {
            $result = $this->installer->install($code, Auth::user(), force: true);
        } catch (\Throwable $e) {
            return back()->with('error', 'Install failed: ' . $e->getMessage());
        }

        $redirect = redirect()->route('admin.modules.show', $code)->with(
            'success',
            "Module '{$result['module']->name}' installed — {$result['copied']} files copied, "
                . count($result['migrations']) . ' migrations run. '
                . ($result['module']->isEnabled() ? '' : 'It is not active yet — press Enable to switch it on.')
        );

        if ($result['plain_key']) {
            $redirect->with('new_api_key', $result['plain_key']);
        }

        return $redirect;
    }

    public function enable(string $code)
    {
        $module = $this->installer->enable($code);

        return back()->with('success', "Module '{$module->name}' enabled.");
    }

    public function disable(string $code)
    {
        $module = $this->installer->disable($code);

        return back()->with('success', "Module '{$module->name}' disabled. Its files, tables and data are untouched.");
    }

    public function uninstall(string $code)
    {
        try {
            $module = $this->installer->uninstall($code);
        } catch (\Throwable $e) {
            return back()->with('error', 'Uninstall failed: ' . $e->getMessage());
        }

        return redirect()->route('admin.modules.index')->with(
            'success',
            "Module '{$module->name}' uninstalled — its tables were dropped and its files removed. "
                . 'The package is still on disk, so it can be installed again at any time.'
        );
    }

    /**
     * Every source file in the package, grouped for the detail-page tabs.
     * The page shows exactly what will land in the app, read from disk.
     *
     * @return array<string, array<int, array{name: string, source: string}>>
     */
    private function packageSources(string $code): array
    {
        $groups = [
            'migrations' => 'database/migrations',
            'seeders'    => 'database/seeders',
            'views'      => 'resources/views',
            'components' => 'components',
            'routes'     => 'routes',
            'src'        => 'src',
        ];

        $files = [];

        foreach ($groups as $group => $relative) {
            $dir = $this->registry->packagePath($code, $relative);

            if (! File::isDirectory($dir)) {
                continue;
            }

            foreach (File::allFiles($dir) as $file) {
                $files[$group][] = [
                    'name'   => str_replace('\\', '/', $file->getRelativePathname()),
                    'source' => File::get($file->getPathname()),
                ];
            }
        }

        return $files;
    }
}

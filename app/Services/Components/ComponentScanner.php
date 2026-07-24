<?php

namespace App\Services\Components;

use App\Models\Component;
use App\Models\ComponentUsage;
use App\Services\Modules\ModuleRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Reads the blades and rebuilds `component_usages` from what it finds.
 *
 * The usage table is derived, never authored: the answer to "where is the blood
 * pressure component used?" has to come from the blades themselves, or it becomes
 * a list that was true once. Adding a <x-ohims.* /> tag and re-scanning is the
 * only way to register a usage.
 *
 * Module views are read from the package (modules/<CODE>/resources/views), not
 * from the copies the installer drops into resources/views/clinical/<code> —
 * the package is the source of truth, the copies are generated artifacts.
 */
class ComponentScanner
{
    /** <x-ohims.blood-pressure ... /> or ... ></x-ohims.blood-pressure> */
    private const TAG_PATTERN = '/<x-ohims\.([a-z0-9][a-z0-9._-]*)((?:\s+[^>]*?)?)\/?>/i';

    public function __construct(private ModuleRegistry $modules)
    {
    }

    /**
     * Rescan everything and replace the usage table.
     *
     * @return array{scanned:int, usages:int, unknown:array<int, string>}
     */
    public function sync(): array
    {
        if (! Schema::hasTable('component_usages')) {
            return ['scanned' => 0, 'usages' => 0, 'unknown' => []];
        }

        $components = Component::pluck('id', 'slug');
        $rows       = [];
        $unknown    = [];
        $scanned    = 0;

        foreach ($this->bladeFiles() as $file) {
            $scanned++;

            foreach ($this->usagesIn($file['path']) as $usage) {
                if (! isset($components[$usage['slug']])) {
                    $unknown[] = $usage['slug'];
                    continue;
                }

                $rows[] = [
                    'component_id'         => $components[$usage['slug']],
                    'module_code'          => $file['module_code'],
                    'module_name'          => $file['module_name'],
                    'view_name'            => $this->viewName($file['blade_path']),
                    'blade_path'           => $file['blade_path'],
                    'short_code'           => $usage['short_code'],
                    'box_label'            => $usage['box_label'],
                    'terminology_category' => $usage['category'],
                    'source_line'          => $usage['line'],
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ];
            }
        }

        DB::transaction(function () use ($rows) {
            ComponentUsage::query()->delete();

            foreach (array_chunk($rows, 200) as $chunk) {
                ComponentUsage::insert($chunk);
            }
        });

        return [
            'scanned' => $scanned,
            'usages'  => count($rows),
            'unknown' => array_values(array_unique($unknown)),
        ];
    }

    /**
     * Every blade the scanner considers, tagged with its owning module.
     *
     * @return array<int, array{path:string, blade_path:string, module_code:string, module_name:string}>
     */
    private function bladeFiles(): array
    {
        $files       = [];
        $moduleCodes = array_keys($this->modules->all());

        // ── Core clinical blades ────────────────────────────────────────────
        foreach (config('components.scan', []) as $scanKey => $root) {
            if (! File::isDirectory($root)) {
                continue;
            }

            // A scan key may be qualified ("core:components") so one module can
            // list several roots; everything before the colon is the module.
            $moduleCode = Str::before($scanKey, ':');

            foreach (File::allFiles($root) as $file) {
                if (! Str::endsWith($file->getFilename(), '.blade.php')) {
                    continue;
                }

                $bladePath = $this->bladePath($file->getPathname());

                // clinical/<module code>/... is an installed module's copied views;
                // they are scanned from the package instead, so skip them here.
                $segments = explode('.', $bladePath);
                if (($segments[0] ?? null) === 'clinical' && in_array($segments[1] ?? '', $moduleCodes, true)) {
                    continue;
                }

                $files[] = [
                    'path'        => $file->getPathname(),
                    'blade_path'  => $bladePath,
                    'module_code' => $moduleCode,
                    'module_name' => $moduleCode === 'core' ? 'GMC Core' : $moduleCode,
                ];
            }
        }

        // ── Module packages ─────────────────────────────────────────────────
        foreach ($this->modules->all() as $code => $entry) {
            $root = $this->modules->packagePath($code, 'resources/views');

            if (! File::isDirectory($root)) {
                continue;
            }

            foreach (File::allFiles($root) as $file) {
                if (! Str::endsWith($file->getFilename(), '.blade.php')) {
                    continue;
                }

                $relative = str_replace(['\\', '/'], '.', $file->getRelativePathname());

                $files[] = [
                    'path'        => $file->getPathname(),
                    'blade_path'  => 'clinical.' . $code . '.' . Str::beforeLast($relative, '.blade.php'),
                    'module_code' => $code,
                    'module_name' => $entry['name'] ?? strtoupper($code),
                ];
            }
        }

        return $files;
    }

    /**
     * Every component call site in one blade.
     *
     * @return array<int, array{slug:string, short_code:string, box_label:?string, category:?string, line:int}>
     */
    private function usagesIn(string $path): array
    {
        $source = $this->stripComments(File::get($path));

        if (! preg_match_all(self::TAG_PATTERN, $source, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
            return [];
        }

        $found = [];

        foreach ($matches as $match) {
            $slug       = strtolower($match[1][0]);
            $attributes = $this->attributes($match[2][0] ?? '');
            $line       = substr_count(substr($source, 0, $match[0][1]), "\n") + 1;

            $found[] = [
                'slug'       => $slug,
                'short_code' => $attributes['code'] ?? $this->defaultShortCode($slug),
                'box_label'  => $attributes['label'] ?? null,
                'category'   => $attributes['category'] ?? null,
                'line'       => $line,
            ];
        }

        return $found;
    }

    /**
     * Blank out Blade comments before matching.
     *
     * A tag named in a comment — a usage list at the top of a page, a block
     * commented out during debugging — is documentation, not a call site, and
     * counting it would put a row in the usage table for markup that never
     * renders. Newlines are preserved so reported line numbers stay true.
     */
    private function stripComments(string $source): string
    {
        return preg_replace_callback(
            '/\{\{--.*?--\}\}/s',
            fn ($m) => str_repeat("\n", substr_count($m[0], "\n")),
            $source
        ) ?? $source;
    }

    /**
     * Attribute values off a tag. Bound attributes (:label="$x") keep their
     * expression — showing `$sec['label']` is more honest than showing nothing,
     * and it tells the reader the box is generated in a loop.
     *
     * @return array<string, string>
     */
    private function attributes(string $raw): array
    {
        $out = [];

        if (preg_match_all('/(?<bind>:?)(?<name>[a-z0-9-]+)\s*=\s*"(?<value>[^"]*)"/i', $raw, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $name = strtolower($match['name']);

                if (isset($out[$name])) {
                    continue;
                }

                $out[$name] = $match['bind'] === ':'
                    ? '{{ ' . trim($match['value']) . ' }}'
                    : $match['value'];
            }
        }

        return $out;
    }

    /** A component called without an explicit code is listed under its own. */
    private function defaultShortCode(string $slug): string
    {
        return Component::where('slug', $slug)->value('code') ?? strtoupper($slug);
    }

    private function bladePath(string $absolute): string
    {
        $relative = Str::after(str_replace('\\', '/', $absolute), str_replace('\\', '/', resource_path('views')) . '/');

        return str_replace('/', '.', Str::beforeLast($relative, '.blade.php'));
    }

    private function viewName(string $bladePath): string
    {
        $names = config('components.view_names', []);

        if (isset($names[$bladePath])) {
            return $names[$bladePath];
        }

        // Unlisted blade: build something readable rather than showing a dotted path.
        $tail = collect(explode('.', $bladePath))
            ->reject(fn ($segment) => in_array($segment, ['clinical', 'resources', 'views'], true))
            ->map(fn ($segment) => Str::headline(str_replace('_', ' ', ltrim($segment, '_'))));

        return $tail->implode(' — ') ?: $bladePath;
    }
}

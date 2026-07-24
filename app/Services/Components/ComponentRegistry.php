<?php

namespace App\Services\Components;

use App\Models\Component;
use App\Models\Module;
use App\Services\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the `components` table in step with its declarations: config/components.php
 * for the core, and the `components` key of each installed module's manifest.
 *
 * The table is a cache of those declarations, never the source of truth — the only
 * column an admin owns is `status`, which is why sync preserves it.
 */
class ComponentRegistry
{
    public function __construct(private ModuleRegistry $modules)
    {
    }

    /**
     * Rewrite the catalogue from config + manifests.
     *
     * @return array{created:int, updated:int, removed:int}
     */
    public function sync(): array
    {
        if (! Schema::hasTable('components')) {
            return ['created' => 0, 'updated' => 0, 'removed' => 0];
        }

        $declared = [];
        $created  = 0;
        $updated  = 0;

        foreach ($this->coreDeclarations() as $definition) {
            [$was, $isNew] = $this->upsert($definition, null);
            $declared[]    = $was->code;
            $isNew ? $created++ : $updated++;
        }

        foreach ($this->moduleDeclarations() as [$definition, $moduleId]) {
            [$was, $isNew] = $this->upsert($definition, $moduleId);
            $declared[]    = $was->code;
            $isNew ? $created++ : $updated++;
        }

        // A component whose declaration is gone (module uninstalled, entry removed
        // from config) leaves the catalogue — and its usages cascade with it.
        $removed = Component::whereNotIn('code', $declared)->delete();

        return ['created' => $created, 'updated' => $updated, 'removed' => $removed];
    }

    /** @return array<int, array> core component definitions */
    public function coreDeclarations(): array
    {
        return config('components.components', []);
    }

    /**
     * Components shipped by installed modules.
     *
     * @return array<int, array{0: array, 1: int}> [definition, module_id]
     */
    public function moduleDeclarations(): array
    {
        $out = [];

        foreach ($this->modules->installed() as $module) {
            $manifest = $this->modules->manifest($module->code) ?? $module->manifest ?? [];

            foreach ($manifest['components'] ?? [] as $definition) {
                if (! isset($definition['code'], $definition['slug'], $definition['name'])) {
                    continue;
                }

                $out[] = [$definition, $module->id];
            }
        }

        return $out;
    }

    /** @return array{0: Component, 1: bool} the row and whether it was created */
    private function upsert(array $definition, ?int $moduleId): array
    {
        $existing = Component::where('code', $definition['code'])->first();

        $attributes = [
            'slug'         => $definition['slug'],
            'name'         => $definition['name'],
            'description'  => $definition['description'] ?? null,
            'group'        => $definition['group'] ?? 'clinical',
            'icon'         => $definition['icon'] ?? 'bi-puzzle',
            'accent'       => $definition['accent'] ?? '#4f46e5',
            'view'         => $definition['view'] ?? 'components.ohims.' . $definition['slug'],
            'version'      => $definition['version'] ?? '1.0.0',
            'props'        => $definition['props'] ?? [],
            'requires'     => $definition['requires'] ?? [],
            'capabilities' => $definition['capabilities'] ?? [],
            'routes'       => $definition['routes'] ?? [],
            'module_id'    => $moduleId,
            'is_system'    => $moduleId === null,
            'sort_order'   => $definition['sort_order'] ?? 100,
        ];

        // status is the admin's, not the declaration's — a re-sync must not
        // silently switch a deliberately disabled component back on.
        if (! $existing) {
            $attributes['status'] = $definition['status'] ?? 'enabled';
        }

        $component = Component::updateOrCreate(['code' => $definition['code']], $attributes);

        return [$component, ! $existing];
    }

    /** Every component, core first, in display order. */
    public function all()
    {
        return Component::with('module')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function find(string $code): ?Component
    {
        return Component::with('module')->where('code', $code)->first();
    }

    /**
     * Is this component available to render? Disabled components, and components
     * belonging to a disabled module, render nothing.
     */
    public function enabled(string $code): bool
    {
        $component = Component::where('code', $code)->first();

        if (! $component || ! $component->isEnabled()) {
            return false;
        }

        if ($component->module_id === null) {
            return true;
        }

        return Module::where('id', $component->module_id)->where('status', 'enabled')->exists();
    }
}

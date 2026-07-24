<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Component;
use App\Models\TerminologyCategory;
use App\Services\Components\ComponentRegistry;
use App\Services\Components\ComponentScanner;
use Illuminate\Support\Facades\File;

/**
 * The admin face of the component catalogue: a card per registered component,
 * and a detail page that answers the question a module author actually has —
 * what does this render, what props does it take, and where is it already used.
 */
class ComponentController extends Controller
{
    public function __construct(
        private ComponentRegistry $registry,
        private ComponentScanner $scanner,
    ) {
    }

    public function index()
    {
        $components = $this->registry->all();

        return view('admin.components.index', [
            'components' => $components,
            'groups'     => $components->groupBy('group'),
            'usageCount' => Component::withCount('usages')->pluck('usages_count', 'id'),
        ]);
    }

    public function show(string $code)
    {
        $component = $this->registry->find(strtoupper($code));

        abort_unless($component, 404);

        $usages = $component->usages()
            ->orderBy('module_code')
            ->orderBy('view_name')
            ->orderBy('short_code')
            ->get();

        // Terminology boxes are shown with the category they write into, so the
        // usage table can say which vocabulary an input box is actually bound to.
        $categories = TerminologyCategory::whereIn('slug', $usages->pluck('terminology_category')->filter())
            ->get()
            ->keyBy('slug');

        return view('admin.components.show', [
            'component'    => $component,
            'usages'       => $usages,
            'categories'   => $categories,
            'dependencies' => $component->dependencies(),
            'dependents'   => $component->dependents(),
            'source'       => $this->source($component),
        ]);
    }

    /** Re-read config + manifests, then re-scan the blades. */
    public function sync()
    {
        $catalogue = $this->registry->sync();
        $scan      = $this->scanner->sync();

        $message = "Catalogue synced — {$catalogue['created']} added, {$catalogue['updated']} updated"
            . ($catalogue['removed'] ? ", {$catalogue['removed']} removed" : '')
            . ". Scanned {$scan['scanned']} blades and found {$scan['usages']} call sites.";

        if ($scan['unknown']) {
            $message .= ' Unregistered tags seen: ' . implode(', ', $scan['unknown']) . '.';
        }

        return back()->with('success', $message);
    }

    public function enable(string $code)
    {
        $component = $this->requireComponent($code);
        $component->update(['status' => 'enabled']);

        return back()->with('success', "Component '{$component->name}' enabled.");
    }

    /**
     * Disabling makes every call site render nothing. The tags stay in the
     * blades — a disabled component is switched off, not torn out.
     */
    public function disable(string $code)
    {
        $component = $this->requireComponent($code);

        $blockedBy = $component->dependents()->filter(fn ($c) => $c->isEnabled());

        if ($blockedBy->isNotEmpty()) {
            return back()->with(
                'error',
                "'{$component->name}' cannot be disabled while "
                    . $blockedBy->pluck('name')->implode(', ')
                    . ' still depend' . ($blockedBy->count() === 1 ? 's' : '') . ' on it.'
            );
        }

        $component->update(['status' => 'disabled']);

        return back()->with(
            'success',
            "Component '{$component->name}' disabled. Its call sites now render nothing; "
                . 'the tags are still in the blades.'
        );
    }

    private function requireComponent(string $code): Component
    {
        $component = $this->registry->find(strtoupper($code));

        abort_unless($component, 404);

        return $component;
    }

    /** The component's blade, read from disk for the source tab. */
    private function source(Component $component): ?string
    {
        $path = resource_path('views/' . str_replace('.', '/', $component->view) . '.blade.php');

        return File::exists($path) ? File::get($path) : null;
    }
}

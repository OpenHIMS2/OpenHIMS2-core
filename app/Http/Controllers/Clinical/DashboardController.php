<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Models\UnitView;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $assignedViews = Auth::user()
            ->views()
            ->with('unit.institution', 'viewTemplate.unitTemplate.module')
            ->get()
            ->filter(fn ($view) => $view->viewTemplate?->unitTemplate?->isAvailable() ?? true)
            ->values();

        return view('clinical.dashboard', compact('assignedViews'));
    }

    public function show(UnitView $unitView)
    {
        if (!Auth::user()->views->contains('id', $unitView->id)) {
            abort(403, 'You are not assigned to this view.');
        }

        $unitView->load('unit.institution', 'viewTemplate.unitTemplate.module');

        $unit         = $unitView->unit;
        $viewTemplate = $unitView->viewTemplate;
        $pageTitle    = $viewTemplate->name . ' — ' . $unit->name;

        // A view owned by a disabled module stays reachable by URL but must
        // not render — the data is intact, the module is just switched off.
        if (! $viewTemplate->unitTemplate->isAvailable()) {
            return response()->view('clinical.module-disabled', [
                'moduleCode' => $viewTemplate->unitTemplate->module?->code ?? $viewTemplate->unitTemplate->code,
            ], 403);
        }

        if (!view()->exists($viewTemplate->blade_path)) {
            return view('clinical.new-page-guide', compact('unitView', 'unit', 'viewTemplate', 'pageTitle'));
        }

        return view($viewTemplate->blade_path, compact('unitView', 'unit', 'viewTemplate', 'pageTitle'));
    }
}

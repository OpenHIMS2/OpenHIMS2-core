<?php

namespace App\Services\ModuleApi\Core;

use App\Models\UnitView;

/** Core endpoints: unit/institution context for a clinical view. */
class UnitsApi
{
    /** All unit_view ids in an institution — how a module scopes "this whole hospital". */
    public function viewsForInstitution(array $params): array
    {
        $ids = UnitView::whereHas('unit', fn ($q) => $q->where('institution_id', (int) ($params['institution_id'] ?? 0)))
            ->pluck('id')
            ->all();

        return ['view_ids' => $ids];
    }

    public function view(array $params): array
    {
        $view = UnitView::with('unit.institution', 'viewTemplate')->find($params['id'] ?? 0);

        if (! $view) {
            return ['found' => false];
        }

        return [
            'found' => true,
            'view'  => [
                'id'                 => $view->id,
                'name'               => $view->name,
                'unit_id'            => $view->unit_id,
                'unit_name'          => $view->unit->name ?? '',
                'institution_id'     => $view->unit->institution_id ?? null,
                'institution_name'   => $view->unit->institution->name ?? '',
                'view_template_code' => $view->viewTemplate->code ?? null,
            ],
        ];
    }
}

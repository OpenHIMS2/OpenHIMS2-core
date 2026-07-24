<?php

namespace App\Services\ModuleApi\Core;

use App\Models\DrugName;

/** Core endpoints: the shared drug dictionary. */
class DrugsApi
{
    public function search(array $params): array
    {
        $q = trim($params['q'] ?? '');

        if ($q === '') {
            return ['drugs' => []];
        }

        $drugs = DrugName::with('default')
            ->where('name', 'like', "%{$q}%")
            ->orderBy('name')
            ->limit((int) ($params['limit'] ?? 20))
            ->get();

        return ['drugs' => $drugs->map(fn ($d) => $this->serialize($d))->all()];
    }

    public function defaults(array $params): array
    {
        $drug = DrugName::with('default')
            ->whereRaw('LOWER(name) = LOWER(?)', [trim($params['name'] ?? '')])
            ->first();

        if (! $drug) {
            return ['found' => false];
        }

        return ['found' => true, 'drug' => $this->serialize($drug)];
    }

    private function serialize(DrugName $drug): array
    {
        return [
            'id'       => $drug->id,
            'name'     => $drug->name,
            'defaults' => $drug->default ? [
                'type'      => $drug->default->type,
                'dose'      => $drug->default->dose,
                'unit'      => $drug->default->unit,
                'frequency' => $drug->default->frequency,
                'duration'  => $drug->default->duration,
            ] : null,
        ];
    }
}

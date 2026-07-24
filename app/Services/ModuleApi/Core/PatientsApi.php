<?php

namespace App\Services\ModuleApi\Core;

use App\Models\Patient;

/** Core endpoints: patient demographics for modules. Arrays in, arrays out. */
class PatientsApi
{
    public function get(array $params): array
    {
        $patient = Patient::with('allergies')->find($params['id'] ?? 0);

        if (! $patient) {
            return ['found' => false];
        }

        return ['found' => true, 'patient' => $this->serialize($patient)];
    }

    public function search(array $params): array
    {
        $q = trim($params['q'] ?? '');

        if ($q === '') {
            return ['patients' => []];
        }

        $patients = Patient::where('name', 'like', "%{$q}%")
            ->orWhere('nic', $q)
            ->orWhere('phn', $q)
            ->orWhere('mobile', $q)
            ->limit((int) ($params['limit'] ?? 15))
            ->get();

        return ['patients' => $patients->map(fn ($p) => $this->serialize($p))->all()];
    }

    private function serialize(Patient $patient): array
    {
        return [
            'id'        => $patient->id,
            'name'      => $patient->name,
            'age'       => $patient->computed_age,
            'gender'    => $patient->gender,
            'nic'       => $patient->nic,
            'phn'       => $patient->phn,
            'mobile'    => $patient->mobile,
            'address'   => $patient->address,
            'allergies' => $patient->relationLoaded('allergies')
                ? $patient->allergies->pluck('allergen')->values()->all()
                : [],
        ];
    }
}

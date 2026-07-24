<?php

namespace App\Services\ModuleApi\Core;

use App\Models\ClinicVisit;
use App\Models\VisitDrug;

/**
 * Core endpoints: the visit/queue data pharmacy-type modules work from.
 * A module never touches clinic_visits/visit_drugs directly — it reads them
 * here and reports fulfilment back through markDispensed.
 */
class VisitsApi
{
    /**
     * Today's (or a given date's) visits for an institution, filtered by
     * status — the raw material of a dispensing queue.
     */
    public function queue(array $params): array
    {
        $institutionId = (int) ($params['institution_id'] ?? 0);
        $date          = $params['date'] ?? now()->toDateString();
        $statuses      = (array) ($params['statuses'] ?? ['visited', 'dispensed']);

        $visits = ClinicVisit::with('patient', 'unit')
            ->where('institution_id', $institutionId)
            ->where('visit_date', $date)
            ->whereIn('status', $statuses)
            ->orderBy('visit_number')
            ->get();

        return ['visits' => $visits->map(fn ($v) => $this->serializeSummary($v))->values()->all()];
    }

    /** Search a day's visits by queue number, clinic/OPD number or patient name. */
    public function search(array $params): array
    {
        $q             = trim($params['q'] ?? '');
        $institutionId = (int) ($params['institution_id'] ?? 0);
        $date          = $params['date'] ?? now()->toDateString();

        if ($q === '') {
            return ['visits' => []];
        }

        $visits = ClinicVisit::with('patient', 'unit')
            ->where('institution_id', $institutionId)
            ->where('visit_date', $date)
            ->where(function ($query) use ($q) {
                $query->where('visit_number', $q)
                    ->orWhere('clinic_number', 'like', "%{$q}%")
                    ->orWhere('opd_number', 'like', "%{$q}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('name', 'like', "%{$q}%"));
            })
            ->limit((int) ($params['limit'] ?? 15))
            ->get();

        return ['visits' => $visits->map(fn ($v) => $this->serializeSummary($v))->values()->all()];
    }

    /** One visit in full: demographics, note, and the prescription lines. */
    public function get(array $params): array
    {
        $visit = ClinicVisit::with('patient.allergies', 'note', 'drugs', 'unit')
            ->find($params['id'] ?? 0);

        if (! $visit) {
            return ['found' => false];
        }

        $note = $visit->note;

        return [
            'found' => true,
            'visit' => $this->serializeSummary($visit) + [
                'visit_date' => $visit->visit_date->toDateString(),
                'height'     => $visit->height,
                'weight'     => $visit->weight,
                'institution_id' => $visit->institution_id,
            ],
            'patient' => [
                'id'        => $visit->patient->id,
                'name'      => $visit->patient->name,
                'age'       => $visit->patient->computed_age,
                'gender'    => $visit->patient->gender,
                'phn'       => $visit->patient->phn,
                'allergies' => $visit->patient->allergies->pluck('allergen')->values()->all(),
            ],
            'note' => $note ? [
                'presenting_complaints'  => $note->presenting_complaints ?? [],
                'past_medical_history'   => $note->past_medical_history ?? [],
                'general_looking'        => $note->general_looking ?? [],
                'cardiology_findings'    => $note->cardiology_findings ?? [],
                'respiratory_findings'   => $note->respiratory_findings ?? [],
                'abdominal_findings'     => $note->abdominal_findings ?? [],
                'management_instruction' => $note->management_instruction ?? [],
            ] : null,
            'drugs' => $visit->drugs->map(fn (VisitDrug $d) => [
                'id'        => $d->id,
                'section'   => $d->section,
                'type'      => $d->type,
                'name'      => $d->name,
                'dose'      => $d->dose,
                'unit'      => $d->unit,
                'frequency' => $d->frequency,
                'duration'  => $d->duration,
                'formatted' => VisitDrug::formatDrug($d->type, $d->name, $d->dose, $d->unit, $d->frequency),
            ])->values()->all(),
        ];
    }

    /** Summaries for a set of visit ids in one call — for module-side reports. */
    public function batch(array $params): array
    {
        $ids = array_filter(array_map('intval', (array) ($params['ids'] ?? [])));

        if (! $ids) {
            return ['visits' => []];
        }

        $visits = ClinicVisit::with('patient', 'unit')
            ->whereIn('id', array_slice($ids, 0, 500))
            ->get();

        return ['visits' => $visits->mapWithKeys(fn ($v) => [$v->id => $this->serializeSummary($v)])->all()];
    }

    /**
     * A module reports a visit's prescription as fulfilled. The only write
     * the core accepts from modules, and it is a pure lifecycle transition.
     */
    public function markDispensed(array $params): array
    {
        $visit = ClinicVisit::find($params['id'] ?? 0);

        if (! $visit) {
            return ['ok' => false, 'error' => 'Visit not found.'];
        }

        if ($visit->status === 'dispensed') {
            return ['ok' => false, 'error' => 'This prescription is already dispensed.'];
        }

        $visit->update(['status' => 'dispensed']);

        return ['ok' => true];
    }

    private function serializeSummary(ClinicVisit $visit): array
    {
        return [
            'id'            => $visit->id,
            'visit_number'  => $visit->visit_number,
            'patient_id'    => $visit->patient_id,
            'patient_name'  => $visit->patient->name ?? '',
            'clinic_number' => $visit->clinic_number,
            'opd_number'    => $visit->opd_number,
            'category'      => $visit->category,
            'status'        => $visit->status,
            'dispensed'     => $visit->status === 'dispensed',
            'unit_name'     => $visit->unit->name ?? '',
        ];
    }
}

<?php

namespace App\Modules\ORTHO\Fhir;

use App\Modules\ORTHO\Models\SurgeryCase;
use App\Support\Fhir\Bundle;
use App\Support\Fhir\OperationOutcome;
use Illuminate\Http\Request;

/**
 * FHIR Procedure resources for the arthroplasty register. Registered with the
 * core FHIR layer through the module manifest — /fhir/Procedure exists only
 * while the ORTHO module is enabled, and the CapabilityStatement says so.
 */
class ProcedureMapper
{
    private const MAX_COUNT     = 200;
    private const DEFAULT_COUNT = 50;

    public function search(Request $request)
    {
        $query = SurgeryCase::query();

        $patient = $request->query('patient') ?? $request->query('subject');
        if ($patient) {
            $query->where('patient_id', str_replace('Patient/', '', $patient));
        }

        $count = max(1, min((int) $request->query('_count', self::DEFAULT_COUNT), self::MAX_COUNT));
        $page  = $query->orderBy('id')->paginate($count)->withQueryString();

        return Bundle::searchset($page, fn (SurgeryCase $c) => $this->map($c), $request->fullUrl());
    }

    public function read(string $id)
    {
        $case = SurgeryCase::find($id);

        return $case
            ? response()->json($this->map($case), 200, ['Content-Type' => 'application/fhir+json'])
            : OperationOutcome::notFound('Procedure', $id);
    }

    /** This module's contribution to Patient/{id}/$everything. */
    public function forPatient(string $patientId): array
    {
        return SurgeryCase::where('patient_id', $patientId)
            ->get()
            ->map(fn (SurgeryCase $c) => $this->map($c))
            ->all();
    }

    public function map(SurgeryCase $c): array
    {
        return array_filter([
            'resourceType' => 'Procedure',
            'id'           => (string) $c->id,
            'identifier'   => [['system' => url('/fhir/identifier/surgery'), 'value' => $c->reg_no]],
            'status'       => $c->surgery_done ? 'completed' : 'preparation',
            'code'         => ['text' => trim($c->arthroplasty_type . ' ' . ($c->surgery_category ?? ''))],
            'subject'      => ['reference' => "Patient/{$c->patient_id}"],
            'performedDateTime' => $c->surgery_done ? $c->surgery_date?->toDateString() : null,
            'bodySite'     => $c->side ? [['text' => $c->side]] : [],
            'reasonCode'   => $c->indication ? [['text' => $c->indication]] : [],
            'note'         => $c->implant_detail ? [['text' => $c->implant_detail]] : [],
        ], fn ($v) => $v !== null && $v !== []);
    }
}

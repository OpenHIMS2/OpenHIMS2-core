<?php

namespace App\Support\Fhir;

use App\Models\BloodPressureReading;
use App\Models\ClinicVisit;
use App\Models\DrugName;
use App\Models\Institution;
use App\Models\Investigation;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\VisitDrug;

/**
 * Maps this system's records onto FHIR R4 resources.
 *
 * Only fields we actually hold are emitted — an empty or invented element is
 * worse than an absent one, because the receiving system cannot tell the
 * difference between "we don't know" and "it is blank".
 */
class Mapper
{
    public function __construct(private TerminologyCoder $coder = new TerminologyCoder())
    {
    }

    // ── Patient ──────────────────────────────────────────────────────────────

    public function patient(Patient $p): array
    {
        $address = $p->toFhirAddress();

        return array_filter([
            'resourceType'  => 'Patient',
            'id'            => (string) $p->id,
            'identifier'    => $this->patientIdentifiers($p),
            // A deceased patient's record is not active, and saying so is the
            // difference between "no longer attending" and "never existed".
            'active'        => ! $p->isDeceased(),
            'name'          => [$p->toHumanName()],
            'telecom'       => $p->toTelecom(),
            'gender'        => $this->gender($p->gender),
            'birthDate'     => $p->dob?->toDateString(),
            'deceasedDateTime' => $p->deceased_date?->toDateString(),
            'address'       => $address ? [$address] : [],
            'maritalStatus' => $this->maritalStatus($p->marital_status),
            'communication' => $this->communication($p->preferred_language),
            'contact'       => $this->guardian($p),
            'managingOrganization' => $p->institution_id
                ? ['reference' => 'Organization/' . $p->institution_id]
                : null,
        ], fn ($v) => $v !== null && $v !== []);
    }

    private function patientIdentifiers(Patient $p): array
    {
        $systems = config('patients.identifier_systems', []);
        $ids     = [];

        // The PHN is this system's own handle on the patient; the NIC is the
        // national one, and is what another Sri Lankan system will match on.
        if ($p->phn) {
            $ids[] = [
                'use'    => 'usual',
                'system' => $systems['phn'] ?? url('/fhir/identifier/phn'),
                'value'  => $p->phn,
            ];
        }

        if ($p->nic) {
            $ids[] = [
                'use'    => 'official',
                'type'   => ['text' => 'National Identity Card'],
                'system' => $systems['nic'] ?? 'http://moh.gov.lk/nic',
                'value'  => $p->nic,
            ];
        }

        // The patient with no NIC — a foreign national, a child — is still
        // identifiable, and dropping the passport would lose the only handle
        // an external system has on them.
        if ($p->passport_no) {
            $ids[] = [
                'use'    => 'secondary',
                'type'   => ['text' => 'Passport Number'],
                'system' => $systems['passport'] ?? 'http://moh.gov.lk/passport',
                'value'  => $p->passport_no,
            ];
        }

        return $ids;
    }

    /**
     * Patient.contact. Emitted whenever anything about the guardian is known;
     * the relationship is coded from HL7 v3 RoleCode when it was recorded and
     * falls back to plain text rather than guessing a code.
     */
    private function guardian(Patient $p): array
    {
        if (! $p->guardian_nic && ! $p->guardian_mobile && ! $p->guardian_name) {
            return [];
        }

        $relationships = config('patients.guardian_relationship', []);
        $code          = $p->guardian_relationship;

        $relationship = $code && isset($relationships[$code])
            ? [[
                'coding' => [[
                    'system'  => 'http://terminology.hl7.org/CodeSystem/v3-RoleCode',
                    'code'    => $code,
                    'display' => $relationships[$code],
                ]],
                'text' => $relationships[$code],
            ]]
            : [['text' => 'Guardian']];

        return [array_filter([
            'relationship' => $relationship,
            'name'         => $p->guardian_name ? ['text' => $p->guardian_name] : null,
            'telecom'      => $p->guardian_mobile
                ? [['system' => 'phone', 'value' => $p->guardian_mobile, 'use' => 'mobile']]
                : [],
        ], fn ($v) => $v !== null && $v !== [])];
    }

    /** Patient.maritalStatus — HL7 v3 MaritalStatus, or nothing. */
    private function maritalStatus(?string $code): ?array
    {
        $statuses = config('patients.marital_status', []);

        if (! $code || ! isset($statuses[$code])) {
            return null;
        }

        return [
            'coding' => [[
                'system'  => 'http://terminology.hl7.org/CodeSystem/v3-MaritalStatus',
                'code'    => $code,
                'display' => $statuses[$code],
            ]],
            'text' => $statuses[$code],
        ];
    }

    /** Patient.communication — BCP-47, as FHIR requires for language. */
    private function communication(?string $language): array
    {
        $languages = config('patients.languages', []);

        if (! $language || ! isset($languages[$language])) {
            return [];
        }

        return [[
            'language' => [
                'coding' => [[
                    'system'  => 'urn:ietf:bcp:47',
                    'code'    => $language,
                    'display' => $languages[$language],
                ]],
                'text' => $languages[$language],
            ],
            'preferred' => true,
        ]];
    }

    /**
     * Patient.gender has a required binding to administrative-gender, so an
     * unrecognised value must become `unknown`, never be passed through.
     */
    private function gender(?string $g): ?string
    {
        return match (mb_strtolower((string) $g)) {
            'male', 'm'   => 'male',
            'female', 'f' => 'female',
            'other', 'o'  => 'other',
            'unknown'     => 'unknown',
            ''            => null,
            default       => 'unknown',
        };
    }

    // ── Organization ─────────────────────────────────────────────────────────

    public function organization(Institution $i): array
    {
        return array_filter([
            'resourceType' => 'Organization',
            'id'           => (string) $i->id,
            'identifier'   => $i->code ? [['system' => url('/fhir/identifier/institution'), 'value' => $i->code]] : [],
            'active'       => true,
            'name'         => $i->name,
            'telecom'      => array_values(array_filter([
                $i->phone ? ['system' => 'phone', 'value' => $i->phone] : null,
                $i->email ? ['system' => 'email', 'value' => $i->email] : null,
            ])),
            'address'   => $i->address ? [['text' => $i->address]] : [],
            'partOf'    => $i->parent_id ? ['reference' => "Organization/{$i->parent_id}"] : null,
        ], fn ($v) => $v !== null && $v !== []);
    }

    // ── Encounter ────────────────────────────────────────────────────────────

    public function encounter(ClinicVisit $v): array
    {
        return array_filter([
            'resourceType' => 'Encounter',
            'id'           => (string) $v->id,
            'identifier'   => array_values(array_filter([
                $v->visit_number ? ['system' => url('/fhir/identifier/visit'), 'value' => (string) $v->visit_number] : null,
                $v->opd_number   ? ['system' => url('/fhir/identifier/opd'),   'value' => (string) $v->opd_number] : null,
            ])),
            'status' => match ($v->status) {
                'waiting'     => 'planned',
                'in_progress' => 'in-progress',
                'visited', 'dispensed' => 'finished',
                'cancelled'   => 'cancelled',
                default       => 'unknown',
            },
            'class' => [
                'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code'    => 'AMB',
                'display' => 'ambulatory',
            ],
            'subject'      => ['reference' => "Patient/{$v->patient_id}"],
            'period'       => $v->visit_date ? ['start' => $v->visit_date->toDateString()] : null,
            'serviceProvider' => $v->institution_id ? ['reference' => "Organization/{$v->institution_id}"] : null,
        ], fn ($v) => $v !== null && $v !== []);
    }

    // ── Condition ────────────────────────────────────────────────────────────

    /**
     * Conditions come from the coded terminology boxes on a visit note, not from
     * a conditions table — so their ids are derived and stable only while the
     * note's arrays keep their order. Documented as such.
     *
     * @return array<int, array>
     */
    public function conditionsForVisit(ClinicVisit $visit): array
    {
        $note = $visit->note;

        if (! $note) {
            return [];
        }

        $out = [];

        foreach (['presenting_complaints', 'past_medical_history'] as $category) {
            foreach ((array) ($note->{$category} ?? []) as $i => $text) {
                $text = is_array($text) ? ($text['term'] ?? null) : $text;

                if (! $concept = $this->coder->term($category, $text)) {
                    continue;
                }

                $out[] = array_filter([
                    'resourceType' => 'Condition',
                    'id'           => "{$note->id}-{$category}-{$i}",
                    'clinicalStatus' => [
                        'coding' => [[
                            'system' => 'http://terminology.hl7.org/CodeSystem/condition-clinical',
                            'code'   => 'active',
                        ]],
                    ],
                    'category' => [[
                        'coding' => [[
                            'system' => 'http://terminology.hl7.org/CodeSystem/condition-category',
                            'code'   => $category === 'presenting_complaints' ? 'problem-list-item' : 'encounter-diagnosis',
                        ]],
                        'text' => $category === 'presenting_complaints' ? 'Presenting complaint' : 'Past medical history',
                    ]],
                    'code'       => $concept,
                    'subject'    => ['reference' => "Patient/{$visit->patient_id}"],
                    'encounter'  => ['reference' => "Encounter/{$visit->id}"],
                    'recordedDate' => $visit->visit_date?->toDateString(),
                ]);
            }
        }

        return $out;
    }

    // ── Observation ──────────────────────────────────────────────────────────

    public function bloodPressure(BloodPressureReading $bp): array
    {
        return array_filter([
            'resourceType' => 'Observation',
            'id'           => "bp-{$bp->id}",
            'status'       => 'final',
            'category'     => [[
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/observation-category',
                    'code'   => 'vital-signs',
                ]],
            ]],
            'code'      => TerminologyCoder::loinc('85354-9', 'Blood pressure panel'),
            'subject'   => ['reference' => 'Patient/' . $bp->visit?->patient_id],
            'encounter' => ['reference' => "Encounter/{$bp->visit_id}"],
            'effectiveDateTime' => $bp->recorded_at?->toIso8601String(),
            'component' => [
                [
                    'code'          => TerminologyCoder::loinc('8480-6', 'Systolic blood pressure'),
                    'valueQuantity' => self::quantity($bp->systolic, 'mm[Hg]', 'mmHg'),
                ],
                [
                    'code'          => TerminologyCoder::loinc('8462-4', 'Diastolic blood pressure'),
                    'valueQuantity' => self::quantity($bp->diastolic, 'mm[Hg]', 'mmHg'),
                ],
            ],
        ], fn ($v) => $v !== null && $v !== []);
    }

    /**
     * An investigation result. The name is coded to LOINC if the admin mapped it
     * in the investigations terminology box.
     *
     * The value is stored as free text here, so it is emitted as valueString
     * rather than a fabricated valueQuantity — guessing a unit would be inventing
     * clinical data.
     */
    public function investigation(Investigation $inv): array
    {
        return array_filter([
            'resourceType' => 'Observation',
            'id'           => "inv-{$inv->id}",
            'status'       => 'final',
            'category'     => [[
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/observation-category',
                    'code'   => 'laboratory',
                ]],
            ]],
            'code'      => $this->coder->term('investigations', $inv->name) ?? ['text' => $inv->name],
            'subject'   => ['reference' => 'Patient/' . $inv->visit?->patient_id],
            'encounter' => ['reference' => "Encounter/{$inv->visit_id}"],
            'effectiveDateTime' => $inv->recorded_at?->toIso8601String(),
            'valueString'       => $inv->value,
        ], fn ($v) => $v !== null && $v !== []);
    }

    /** Height and weight recorded on the visit itself. */
    public function visitVitals(ClinicVisit $v): array
    {
        $vitals = [
            ['height', '8302-2', 'Body height', 'cm',   'cm'],
            ['weight', '29463-7', 'Body weight', 'kg',  'kg'],
        ];

        $out = [];

        foreach ($vitals as [$field, $loinc, $display, $unit, $code]) {
            if ($v->{$field} === null || $v->{$field} === '') {
                continue;
            }

            $out[] = array_filter([
                'resourceType' => 'Observation',
                'id'           => "vital-{$v->id}-{$field}",
                'status'       => 'final',
                'category'     => [[
                    'coding' => [[
                        'system' => 'http://terminology.hl7.org/CodeSystem/observation-category',
                        'code'   => 'vital-signs',
                    ]],
                ]],
                'code'      => TerminologyCoder::loinc($loinc, $display),
                'subject'   => ['reference' => "Patient/{$v->patient_id}"],
                'encounter' => ['reference' => "Encounter/{$v->id}"],
                'effectiveDateTime' => $v->visit_date?->toDateString(),
                'valueQuantity'     => self::quantity($v->{$field}, $code, $unit),
            ]);
        }

        return $out;
    }

    private static function quantity($value, string $code, string $unit): ?array
    {
        return is_numeric($value) ? [
            'value'  => (float) $value,
            'unit'   => $unit,
            'system' => 'http://unitsofmeasure.org',
            'code'   => $code,
        ] : null;
    }

    // ── MedicationRequest ────────────────────────────────────────────────────

    public function medicationRequest(VisitDrug $d): array
    {
        return array_filter([
            'resourceType' => 'MedicationRequest',
            'id'           => (string) $d->id,
            'status'       => 'active',
            'intent'       => 'order',
            'medicationCodeableConcept' => $this->coder->drug($d->name) ?? ['text' => $d->name],
            'subject'      => ['reference' => 'Patient/' . $d->visit?->patient_id],
            'encounter'    => ['reference' => "Encounter/{$d->visit_id}"],
            'authoredOn'   => $d->created_at?->toIso8601String(),
            'dosageInstruction' => [array_filter([
                // The dose ("500"), unit ("mg"), frequency ("bd") and route are
                // recorded as separate free-text fields with no coded equivalent,
                // so they are surfaced as a human-readable instruction rather than
                // forced into a structured Dosage that would misrepresent them.
                'text'  => trim(collect([$d->dose, $d->unit, $d->frequency, $d->duration])->filter()->implode(' ')) ?: null,
                'route' => $d->type ? ['text' => $d->type] : null,
            ], fn ($v) => $v !== null)],
        ], fn ($v) => $v !== null && $v !== []);
    }

    // ── AllergyIntolerance ───────────────────────────────────────────────────

    public function allergyIntolerance(PatientAllergy $a): array
    {
        return array_filter([
            'resourceType'   => 'AllergyIntolerance',
            'id'             => (string) $a->id,
            'clinicalStatus' => [
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/allergyintolerance-clinical',
                    'code'   => 'active',
                ]],
            ],
            // The allergen is free text — we do not claim it is coded.
            'code'         => ['text' => $a->allergen],
            'patient'      => ['reference' => "Patient/{$a->patient_id}"],
            'recordedDate' => $a->created_at?->toIso8601String(),
        ], fn ($v) => $v !== null && $v !== []);
    }

    // Procedure mapping ships with the ORTHO module (ProcedureMapper).

    // ── Medication (the drug dictionary itself) ──────────────────────────────

    public function medication(DrugName $d): array
    {
        return [
            'resourceType' => 'Medication',
            'id'           => (string) $d->id,
            'code'         => TerminologyCoder::concept($d->mappings->all(), $d->name),
            'status'       => 'active',
        ];
    }
}

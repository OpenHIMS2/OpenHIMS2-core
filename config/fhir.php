<?php

/*
|--------------------------------------------------------------------------
| FHIR API surface
|--------------------------------------------------------------------------
|
| Single source of truth for what the FHIR API exposes. The CapabilityStatement
| at /fhir/metadata, the admin documentation page and the API-key scope picker
| are all generated from this — so they cannot drift apart, which is the usual
| way integration docs become lies.
|
*/

return [

    'version' => '1.0.0',

    'resources' => [

        'Patient' => [
            'scope'       => 'patient.read',
            'source'      => 'patients',
            'description' => 'Demographics. Identified by PHN and by NIC — an external system will normally match on NIC.',
            'search'      => [
                'identifier' => 'token',
                'name'       => 'string',
                'gender'     => 'token',
                'birthdate'  => 'date',
            ],
            'operations' => [
                '$everything' => 'The patient plus every encounter, condition, observation, prescription, allergy and procedure held for them, in one Bundle.',
            ],
        ],

        'Encounter' => [
            'scope'       => 'encounter.read',
            'source'      => 'clinic_visits',
            'description' => 'Clinic visits. Always ambulatory (AMB).',
            'search'      => [
                'patient' => 'reference',
                'date'    => 'date',
            ],
        ],

        'Condition' => [
            'scope'       => 'condition.read',
            'source'      => 'visit_notes',
            'description' => 'Presenting complaints and past medical history, coded to ICD-10-CM where the term has been mapped. Derived from visit notes, so the "patient" parameter is required.',
            'search'      => ['patient' => 'reference'],
        ],

        'Observation' => [
            'scope'       => 'observation.read',
            'source'      => 'blood_pressure_readings, investigations, clinic_visits',
            'description' => 'Vital signs (BP, height, weight) with static LOINC codes, and investigation results coded to LOINC where mapped. The "patient" parameter is required.',
            'search'      => ['patient' => 'reference'],
        ],

        'MedicationRequest' => [
            'scope'       => 'medicationrequest.read',
            'source'      => 'visit_drugs',
            'description' => 'Prescriptions, coded to RxNorm where the drug has been mapped.',
            'search'      => ['patient' => 'reference'],
        ],

        'AllergyIntolerance' => [
            'scope'       => 'allergyintolerance.read',
            'source'      => 'patient_allergies',
            'description' => 'Recorded allergies. The allergen is free text and is not claimed to be coded.',
            'search'      => ['patient' => 'reference'],
        ],

        'Procedure' => [
            'scope'       => 'procedure.read',
            'source'      => 'surgery_cases',
            'description' => 'The arthroplasty register (THR/TKR/TSR). Provided by the ORTHO module; served only while it is enabled.',
            'search'      => ['patient' => 'reference'],
            'module'      => 'ortho',
        ],

        'Organization' => [
            'scope'       => 'organization.read',
            'source'      => 'institutions',
            'description' => 'The institution hierarchy. `partOf` carries the parent.',
            'search'      => ['name' => 'string'],
        ],

        'Medication' => [
            'scope'       => 'medication.read',
            'source'      => 'drug_names',
            'description' => 'The drug dictionary with its RxNorm codes. Search by `code` to resolve an RxNorm code to this system\'s drug.',
            'search'      => ['code' => 'token'],
        ],

    ],

];

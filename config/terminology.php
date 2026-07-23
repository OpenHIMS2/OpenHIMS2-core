<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Code Systems
    |--------------------------------------------------------------------------
    |
    | Every coding this system can attach to a local concept. The `uri` is the
    | canonical FHIR system identifier — it is what a Coding.system must carry
    | when a record leaves this system, so it is stored here rather than
    | hard-coded at the export site.
    |
    | `driver` selects the lookup backend:
    |   rxnorm  — local mirror of the RxNorm ingredient list (see rxnorm:sync)
    |   nlm     — live NLM Clinical Table Search Service query
    |
    */

    'systems' => [

        'rxnorm' => [
            'label'  => 'RxNorm',
            'uri'    => 'http://www.nlm.nih.gov/research/umls/rxnorm',
            'driver' => 'rxnorm',
        ],

        'icd10cm' => [
            'label'    => 'ICD-10-CM',
            'uri'      => 'http://hl7.org/fhir/sid/icd-10-cm',
            'driver'   => 'nlm',
            'endpoint' => 'icd10cm',
            // The icd10cm table searches the code column only by default, so a
            // plain word like "diabetes" returns nothing without this.
            'sf'       => 'code,name',
            'df'       => 'code,name',
        ],

        'loinc' => [
            'label'    => 'LOINC',
            'uri'      => 'http://loinc.org',
            'driver'   => 'nlm',
            'endpoint' => 'loinc_items',
            'sf'       => 'LOINC_NUM,LONG_COMMON_NAME',
            'df'       => 'LOINC_NUM,LONG_COMMON_NAME',
        ],

        // Operations, for past surgical history. ICD-10-CM cannot carry them —
        // it codes diagnoses, and its Z-codes say only "absent gallbladder", not
        // "cholecystectomy". ICD-10-PCS would be the modern answer but it has no
        // free lookup service, and its codes fix the operative approach and
        // device, which a history line ("Appendicectomy, 2015") does not know.
        // ICD-9-CM Volume 3 is published, freely searchable, and sits at exactly
        // the granularity a history is written at.
        'icd9cm_procedures' => [
            'label'    => 'ICD-9-CM Procedures',
            'uri'      => 'http://hl7.org/fhir/sid/icd-9-cm',
            'driver'   => 'nlm',
            'endpoint' => 'icd9cm_sg',
            // The dotted form (51.22) is how the code is published and read.
            'sf'       => 'code_dotted,long_name',
            'df'       => 'code_dotted,long_name',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Default Category Bindings
    |--------------------------------------------------------------------------
    |
    | Which code system a terminology box is bound to out of the box. A box left
    | out of this list (instructions, durations, social history) has no published
    | code system that fits it, so it stays free text. Admins can rebind any box
    | later; this is only the seeded starting point.
    |
    | Examination findings are bound to ICD-10-CM because that is the only system
    | reachable here that codes clinical findings at all. It is a poor fit and
    | says so honestly: it codes abnormality, not normality, so "Hepatomegaly"
    | gets R16.0 while "Soft, non-tender abdomen" stays uncoded — there is no
    | code for a normal finding. SNOMED CT is the system these belong in, and the
    | day it is licensed here the box can be rebound without touching the terms.
    |
    */

    'category_defaults' => [
        'presenting_complaints'   => 'icd10cm',
        'past_medical_history'    => 'icd10cm',
        'past_surgical_history'   => 'icd9cm_procedures',
        'menstrual_history'       => 'icd10cm',
        'differential_diagnosis'  => 'icd10cm',
        'working_diagnosis'       => 'icd10cm',
        'investigations'          => 'loinc',
        'general_looking'         => 'icd10cm',
        'cardiology_findings'     => 'icd10cm',
        'respiratory_findings'    => 'icd10cm',
        'abdominal_findings'      => 'icd10cm',
        'neurological_findings'   => 'icd10cm',
        'dermatological_findings' => 'icd10cm',
    ],

    /*
    |--------------------------------------------------------------------------
    | Lookup Behaviour
    |--------------------------------------------------------------------------
    */

    // Seconds to cache a remote lookup response.
    'cache_ttl' => 86400,

    // Seconds before a lookup to a terminology server is abandoned. Kept short:
    // a slow server must not hold up an admin who is willing to save uncoded.
    'timeout' => 5,

];

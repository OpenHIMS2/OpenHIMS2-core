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

    ],

    /*
    |--------------------------------------------------------------------------
    | Default Category Bindings
    |--------------------------------------------------------------------------
    |
    | Which code system a terminology box is bound to out of the box. A box left
    | out of this list (instructions, durations, examination findings) has no
    | published code system that fits it, so it stays free text. Admins can
    | rebind any box later; this is only the seeded starting point.
    |
    */

    'category_defaults' => [
        'presenting_complaints'  => 'icd10cm',
        'past_medical_history'   => 'icd10cm',
        'differential_diagnosis' => 'icd10cm',
        'working_diagnosis'      => 'icd10cm',
        'investigations'         => 'loinc',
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

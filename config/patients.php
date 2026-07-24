<?php

/**
 * Value sets for the patient registration record.
 *
 * Single source of truth for the three things that would otherwise be written
 * twice — once as <option> values in the form and once as codes in the FHIR
 * mapper — and drift apart the first time either is edited. Same reason
 * config/fhir.php owns the API surface and config/terminology.php owns the
 * code-system bindings.
 *
 * Every code here is the code the standard publishes, not a local invention,
 * so a stored row already carries its FHIR meaning and needs no translation
 * table on the way out.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Administrative gender — FHIR R4 required binding
    |--------------------------------------------------------------------------
    | http://hl7.org/fhir/ValueSet/administrative-gender
    |
    | `unknown` is part of the value set and is not the same as leaving the
    | field blank: it records that the question was asked and not answered.
    */
    'gender' => [
        'male'    => 'Male',
        'female'  => 'Female',
        'other'   => 'Other',
        'unknown' => 'Unknown',
    ],

    /*
    |--------------------------------------------------------------------------
    | Marital status — HL7 v3 MaritalStatus
    |--------------------------------------------------------------------------
    | http://terminology.hl7.org/CodeSystem/v3-MaritalStatus
    |
    | Trimmed to what a Sri Lankan clinic records. The full code system also
    | carries Annulled, Interlocutory, Polygamous and Domestic Partner; adding
    | one is a line here, and the mapper picks it up unchanged.
    */
    'marital_status' => [
        'S' => 'Never married',
        'M' => 'Married',
        'W' => 'Widowed',
        'D' => 'Divorced',
        'L' => 'Legally separated',
        'U' => 'Unmarried',
    ],

    /*
    |--------------------------------------------------------------------------
    | Guardian relationship — HL7 v3 RoleCode
    |--------------------------------------------------------------------------
    | http://terminology.hl7.org/CodeSystem/v3-RoleCode
    |
    | FHIR's own Patient.contact.relationship value set is deliberately loose
    | ("C" contact, "N" next-of-kin); RoleCode says which relative, which is
    | what a guardian record is actually for.
    */
    'guardian_relationship' => [
        'MTH'   => 'Mother',
        'FTH'   => 'Father',
        'GRPRN' => 'Grandparent',
        'SIB'   => 'Sibling',
        'AUNT'  => 'Aunt',
        'UNCLE' => 'Uncle',
        'GUARD' => 'Legal guardian',
        'CAREGIVER' => 'Caregiver',
        'O'     => 'Other',
    ],

    /*
    |--------------------------------------------------------------------------
    | Preferred language — BCP-47, as FHIR Patient.communication requires
    |--------------------------------------------------------------------------
    | urn:ietf:bcp:47
    */
    'languages' => [
        'si' => 'Sinhala',
        'ta' => 'Tamil',
        'en' => 'English',
    ],

    /*
    |--------------------------------------------------------------------------
    | Identifier systems
    |--------------------------------------------------------------------------
    | The PHN is this system's own handle; the NIC is the national one and is
    | what another Sri Lankan system will match on. Passport covers the patient
    | who has no NIC at all.
    */
    'identifier_systems' => [
        'phn'      => null,                      // resolved to url('/fhir/identifier/phn')
        'nic'      => 'http://moh.gov.lk/nic',
        'passport' => 'http://moh.gov.lk/passport',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default address country — ISO 3166-1 alpha-2, as FHIR Address.country
    |--------------------------------------------------------------------------
    */
    'default_country' => 'LK',

    /*
    |--------------------------------------------------------------------------
    | Age below which a guardian's contact details are required
    |--------------------------------------------------------------------------
    | A child has no NIC and the number on file must reach someone answerable.
    */
    'guardian_required_below_age' => 16,

];

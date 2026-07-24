<?php

/**
 * The reusable component catalogue — single source of truth for the core's own
 * components, exactly as config/fhir.php is for the FHIR API surface.
 *
 * `php artisan components:sync` reads this file (plus the `components` key of
 * every enabled module manifest), writes the `components` table, then scans the
 * blades listed under `scan` to rebuild `component_usages`.
 *
 * Nothing here is read at render time — the blade tag <x-ohims.{slug} /> resolves
 * straight to resources/views/components/ohims/{slug}.blade.php. This catalogue
 * exists so the admin UI, the dependency graph and the docs cannot drift from
 * what is actually on disk.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Where the scanner looks for call sites
    |--------------------------------------------------------------------------
    | Each entry maps a blade root to the module that owns it. Module packages
    | are discovered automatically from modules/<CODE>/resources/views.
    */
    'scan' => [
        'core' => resource_path('views/clinical'),

        // Components compose: DRG-MGMT renders a TERM-BOX for its instruction
        // field. That is a call site like any other and belongs in the table.
        'core:components' => resource_path('views/components/ohims'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Human names for the blades a component can appear in
    |--------------------------------------------------------------------------
    | Keyed by dotted blade path. Anything not listed falls back to a title-cased
    | version of the path, so a new blade still shows up sensibly on day one.
    */
    'view_names' => [
        'clinical.patients.new'             => 'Patient Registration (standalone)',
        'clinical.patients.register'        => 'GMC Registration + Visit',
        'clinical.patients.edit'            => 'Patient Edit',
        'clinical.gmc.doctor'               => 'GMC — Doctor View',
        'clinical.gmc.nurse'                => 'GMC — Nurse View',
        'clinical.gmc.clerk'                => 'GMC — Clerk View',
        'clinical.gmc.doctor.visit'         => 'GMC — Doctor Visit',
        'clinical.doctor.patient_history'   => 'Doctor — Patient Profile',
        'clinical.doctor.visit_summary'     => 'Doctor — Visit Summary',
        'clinical.nurse.patient_history'    => 'Nurse — Patient Profile',
        'clinical.nurse.visit_summary'      => 'Nurse — Visit Summary',
        'clinical.nec.doctor'               => 'NEC — Doctor View',

        'components.ohims.management-drugs' => 'Management Drug List (component)',
        'components.ohims.clinic-drugs'     => 'Clinic Drug Chart (component)',
        'components.ohims.investigations'   => 'Investigations (component)',
        'components.ohims.blood-pressure'   => 'Blood Pressure (component)',
    ],

    /*
    |--------------------------------------------------------------------------
    | Core components
    |--------------------------------------------------------------------------
    | code      short code written at the call site and shown in the usage table
    | slug      blade tag suffix — <x-ohims.{slug} />
    | requires  short codes this component cannot render without
    */
    'components' => [

        [
            'code'        => 'PT-REG',
            'slug'        => 'patient-registration',
            'name'        => 'Patient Registration',
            'group'       => 'patient',
            'icon'        => 'bi-person-plus-fill',
            'accent'      => '#4f46e5',
            'sort_order'  => 10,
            'description' => 'Personal details only — who the patient is, which is the '
                . 'same question in every unit: name, PHN, gender, DOB/age with the '
                . 'under-16 guardian branch, contact identity and address, plus NIC and '
                . 'mobile duplicate detection against existing patients. It deliberately '
                . 'does not own visit category, OPD number or admission vitals: those '
                . 'describe an attendance rather than a person, and every unit template '
                . 'asks for them differently — pass them in the slot and they render as a '
                . 'second column inside the same form. Every other component identifies '
                . 'its record through the patient this one creates, which is why they all '
                . 'depend on it.',
            'requires'    => [],
            'capabilities' => [],
            'routes'      => [
                'clinical.patients.store',
                'clinical.patients.check-duplicate',
                'clinical.patients.add-to-queue',
            ],
            'props' => [
                ['name' => 'unitView',   'type' => 'UnitView', 'required' => true,  'description' => 'The view the registration is being made from; scopes the duplicate check and the cancel link.'],
                ['name' => 'slot',       'type' => 'markup',   'required' => false, 'description' => 'This unit\'s own attendance fields. Rendered as a second column inside the form; omit and the personal details run full width.'],
                ['name' => 'action',     'type' => 'string',   'required' => false, 'description' => 'Form action URL. Defaults to clinical.patients.store for the given view.'],
                ['name' => 'method',     'type' => 'string',   'required' => false, 'description' => 'HTTP verb. Defaults to POST; the edit page passes PATCH.'],
                ['name' => 'patient',    'type' => 'Patient',  'required' => false, 'description' => 'Pass an existing patient to render the form in edit mode.'],
                ['name' => 'submitLabel','type' => 'string',   'required' => false, 'description' => 'Submit button text. Defaults to Register / Save Changes — the component does not know whether a queue is involved.'],
                ['name' => 'showActions','type' => 'bool',     'required' => false, 'description' => 'Render the Cancel/Submit footer. Set false to embed inside a larger form.'],
                ['name' => 'embedded',   'type' => 'bool',     'required' => false, 'description' => 'Render fields only, with no <form> wrapper — for use inside a module modal.'],
                ['name' => 'cancelUrl',  'type' => 'string',   'required' => false, 'description' => 'Where Cancel goes. Defaults to the view\'s dashboard.'],
            ],
        ],

        [
            'code'        => 'BP-VITAL',
            'slug'        => 'blood-pressure',
            'name'        => 'Blood Pressure',
            'group'       => 'observation',
            'icon'        => 'bi-heart-pulse-fill',
            'accent'      => '#dc2626',
            'sort_order'  => 20,
            'description' => 'Blood pressure capture and review in one block: the add form, '
                . 'a Chart/Table toggle, and a reading list that merges this visit\'s '
                . 'readings with the admission reading and every reading from previous '
                . 'visits, sorted oldest to newest. Readings from earlier visits are drawn '
                . 'muted so the current visit stays readable. Classification (Normal / '
                . 'Elevated / High / Crisis) is computed in the table, not stored.',
            'requires'    => ['PT-REG'],
            'capabilities' => ['bp_trends'],
            'routes'      => [
                'clinical.doctor.bp.store',
                'clinical.doctor.bp.delete',
            ],
            'props' => [
                ['name' => 'visit',      'type' => 'ClinicVisit', 'required' => true,  'description' => 'The visit readings are recorded against.'],
                ['name' => 'unitView',   'type' => 'UnitView',    'required' => true,  'description' => 'Scopes the store/delete routes.'],
                ['name' => 'prevVisits', 'type' => 'Collection',  'required' => false, 'description' => 'Earlier visits whose readings are folded into the trend. Defaults to empty.'],
                ['name' => 'readonly',   'type' => 'bool',        'required' => false, 'description' => 'Hide the add form and delete buttons. Defaults to true once the visit is completed.'],
                ['name' => 'mode',       'type' => 'string',      'required' => false, 'description' => 'full | chart | table. Default full (both, with the toggle).'],
            ],
        ],

        [
            'code'        => 'INV-LAB',
            'slug'        => 'investigations',
            'name'        => 'Investigations',
            'group'       => 'observation',
            'icon'        => 'bi-flask-fill',
            'accent'      => '#d97706',
            'sort_order'  => 30,
            'description' => 'Investigation results grouped by test name, each group with its '
                . 'own Chart/Table toggle so a trend across visits is one click away. '
                . 'Numeric series are charted; non-numeric ones fall back to a value/date '
                . 'list rather than pretending to plot text. Adding and deleting are AJAX, '
                . 'so a result lands without losing the rest of the visit form. Test names '
                . 'come from the LOINC-bound Investigations terminology box.',
            'requires'    => ['PT-REG'],
            'capabilities' => ['inv_charts'],
            'routes'      => [
                'clinical.doctor.investigation.store',
                'clinical.doctor.investigation.delete',
            ],
            'props' => [
                ['name' => 'visit',       'type' => 'ClinicVisit', 'required' => true,  'description' => 'The visit results are recorded against.'],
                ['name' => 'unitView',    'type' => 'UnitView',    'required' => true,  'description' => 'Scopes the store/delete routes.'],
                ['name' => 'data',        'type' => 'array',       'required' => false, 'description' => 'Pre-grouped readings keyed by investigation name — normally $allInvData from the controller.'],
                ['name' => 'options',     'type' => 'array',       'required' => false, 'description' => 'Selectable investigation names. Defaults to the Investigations terminology box.'],
                ['name' => 'readonly',    'type' => 'bool',        'required' => false, 'description' => 'Hide the add form. Defaults to true once the visit is completed.'],
            ],
        ],

        [
            'code'        => 'DRG-CLINIC',
            'slug'        => 'clinic-drugs',
            'name'        => 'Clinic Drug Chart',
            'group'       => 'prescribing',
            'icon'        => 'bi-capsule',
            'accent'      => '#059669',
            'sort_order'  => 40,
            'description' => 'The long-term clinic drug chart: an Active Drugs table with '
                . 'inline add/edit/discontinue, a Change List that records every '
                . 'add/edit/discontinue as a sentence, and a paginated Clinic Visit Summary '
                . 'accordion. Drug names autocomplete against the RxNorm-coded drug list, '
                . 'and adding a drug the patient is allergic to raises a confirm dialog '
                . 'rather than silently accepting it.',
            'requires'    => ['PT-REG'],
            'capabilities' => ['prescribing'],
            'routes'      => [
                'clinical.doctor.drug.store',
                'clinical.doctor.drug.update',
                'clinical.doctor.drug.delete',
                'drugs.search',
                'drug.defaults',
            ],
            'props' => [
                ['name' => 'visit',        'type' => 'ClinicVisit', 'required' => true,  'description' => 'The visit drugs are charted against.'],
                ['name' => 'unitView',     'type' => 'UnitView',    'required' => true,  'description' => 'Scopes the drug routes.'],
                ['name' => 'drugs',        'type' => 'Collection',  'required' => true,  'description' => 'Drugs in the clinic section for this visit.'],
                ['name' => 'changes',      'type' => 'Collection',  'required' => false, 'description' => 'Drug change records for the Change List tab.'],
                ['name' => 'summaryVisits','type' => 'Collection',  'required' => false, 'description' => 'Completed clinic visits for the summary accordion.'],
                ['name' => 'readonly',     'type' => 'bool',        'required' => false, 'description' => 'Hide add/edit/delete. Defaults to true once the visit is completed.'],
                ['name' => 'prevVisits',   'type' => 'Collection',  'required' => false, 'description' => 'Earlier visits, used to build the summary accordion when summaryVisits is not passed.'],
            ],
        ],

        [
            'code'        => 'DRG-MGMT',
            'slug'        => 'management-drugs',
            'name'        => 'Management Drug List',
            'group'       => 'prescribing',
            'icon'        => 'bi-clipboard2-check-fill',
            'accent'      => '#7c3aed',
            'sort_order'  => 50,
            'description' => 'The short-course prescription written at this visit, separate '
                . 'from the standing clinic chart. Adds a live pharmacy availability column '
                . 'fed by the GP module over the module API — fail-soft, so an absent or '
                . 'disabled pharmacy leaves the column blank instead of breaking '
                . 'prescribing. "Load Clinic Drugs" copies the standing chart across in one '
                . 'click, marking the copied rows so they are visibly not newly authored.',
            'requires'    => ['PT-REG', 'DRG-CLINIC'],
            'capabilities' => ['prescribing'],
            'routes'      => [
                'clinical.doctor.drug.store',
                'clinical.doctor.drug.update',
                'clinical.doctor.drug.delete',
                'clinical.doctor.drug-stock-check',
            ],
            'props' => [
                ['name' => 'visit',       'type' => 'ClinicVisit', 'required' => true,  'description' => 'The visit the prescription belongs to.'],
                ['name' => 'unitView',    'type' => 'UnitView',    'required' => true,  'description' => 'Scopes the drug routes and the pharmacy stock lookup.'],
                ['name' => 'drugs',       'type' => 'Collection',  'required' => true,  'description' => 'Drugs in the management section for this visit.'],
                ['name' => 'clinicDrugs', 'type' => 'Collection',  'required' => false, 'description' => 'Standing clinic chart, used by the Load Clinic Drugs button.'],
                ['name' => 'showStock',   'type' => 'bool',        'required' => false, 'description' => 'Render the pharmacy availability column. Default true.'],
                ['name' => 'readonly',    'type' => 'bool',        'required' => false, 'description' => 'Hide add/edit/delete. Defaults to true once the visit is completed.'],
            ],
        ],

        [
            'code'        => 'TERM-BOX',
            'slug'        => 'terminology-input',
            'name'        => 'Terminology Input',
            'group'       => 'terminology',
            'icon'        => 'bi-tags-fill',
            'accent'      => '#0891b2',
            'sort_order'  => 60,
            'description' => 'The tag input every coded clinical box is built from: type-ahead '
                . 'against one terminology category, free text accepted when nothing matches, '
                . 'chips with remove, and debounced auto-save into the visit note field it is '
                . 'bound to. Because a box may be bound to ICD-10-CM, ICD-9-CM, LOINC or to no '
                . 'code system at all, the component never assumes a code exists — it stores '
                . 'the term and lets the terminology layer decide what it means. Each call site '
                . 'declares its own short code, which is why this component has one usage row '
                . 'per input box rather than one per view.',
            'requires'    => ['PT-REG'],
            'capabilities' => [],
            'routes'      => [
                'terminology.search',
                'clinical.doctor.save-notes',
            ],
            'props' => [
                ['name' => 'code',      'type' => 'string', 'required' => true,  'description' => 'Short code for this box — appears in the usage table. Must be unique across the app.'],
                ['name' => 'label',     'type' => 'string', 'required' => true,  'description' => 'The box heading shown to the clinician.'],
                ['name' => 'category',  'type' => 'string', 'required' => true,  'description' => 'Terminology category slug the type-ahead searches.'],
                ['name' => 'field',     'type' => 'string', 'required' => true,  'description' => 'visit_notes column the tags are saved into.'],
                ['name' => 'initial',   'type' => 'array',  'required' => false, 'description' => 'Tags to render on load. Defaults to empty.'],
                ['name' => 'saveUrl',   'type' => 'string', 'required' => false, 'description' => 'Auto-save endpoint. Defaults to clinical.doctor.save-notes.'],
                ['name' => 'pairWith',  'type' => 'string', 'required' => false, 'description' => 'Adds a second input joined by a connector — duration, years, when.'],
                ['name' => 'connector', 'type' => 'string', 'required' => false, 'description' => 'Word shown between the two inputs when pairWith is set — ×, for, on.'],
                ['name' => 'placeholder','type' => 'string','required' => false, 'description' => 'Placeholder for the primary input.'],
                ['name' => 'disabled',  'type' => 'bool',   'required' => false, 'description' => 'Render read-only chips with no input.'],
            ],
        ],

    ],
];

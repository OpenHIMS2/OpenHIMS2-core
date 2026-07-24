# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

OpenHIMS2 — Health Information Management System. Laravel 10.10, MySQL (DB name from
`.env` `DB_DATABASE`, currently `openhims2`), XAMPP.
Admin login: `admin@phims.lk` / `password`

**The GMC core + installable modules.** The General Medical Clinic (patients, queue,
visit notes, prescribing, terminology, FHIR API) is the always-present core. Every other
unit template — GP (pharmacy), DC, GI, ORTHO, OFFICE — is an installable module living in
`modules/<CODE>/` and installed from `/admin/modules` (or `php artisan module:install <code>`).

## Setup Commands

```bash
# 1. Install dependencies (run once)
npm install bootstrap bootstrap-icons

# 2. Copy Bootstrap to public/vendor/ (run once, or after npm install)
php artisan app:publish-assets

# 3. Migrate and seed the CORE (admin user + GMC template + terminology)
php artisan migrate:fresh --seed

# 4. Install whichever modules the deployment needs (admin UI or CLI)
php artisan module:install gp
php artisan module:install ortho     # dc / gi / office likewise

# 5. Mirror the RxNorm concept list (needed before drugs can be coded)
php artisan rxnorm:sync

# 6. Re-scan the reusable components after editing a blade that calls one
#    (the seeder and the module installer already do this for you)
php artisan components:sync

# 7. Serve (or use XAMPP at http://localhost/OpenHIMS2-core — the root .htaccess
#    rewrites into public/, so no /public in the URL)
php artisan serve
```

Tests run against a separate `phims_test` database (see `phpunit.xml`), so create it
once with `CREATE DATABASE phims_test;` — otherwise `RefreshDatabase` would drop the
development data.

## Common Development Commands

```bash
php artisan migrate                    # Run pending migrations
php artisan migrate:fresh --seed       # Full reset + re-seed
php artisan make:controller Admin/FooController
php artisan make:model Foo -m
php artisan route:list --path=admin    # Inspect admin routes
php artisan optimize:clear             # Clear all caches
php artisan test                       # Run test suite
php artisan test tests/Feature/FooTest.php
```

## Architecture

### Two Access Modes

| Mode | URL Prefix | Middleware | Who |
|------|-----------|-----------|-----|
| Admin | `/admin` | `admin` | `role = admin` |
| Clinical | `/clinical` | `clinical` | `role = user` |

Both middleware aliases are in `app/Http/Kernel.php`. The `admin` middleware (`app/Http/Middleware/AdminMiddleware.php`) checks `$user->isAdmin()`. The `clinical` middleware redirects admins to their dashboard.

### Database Schema

Core migrations are consolidated in `database/migrations/2026_08_01_*` (one create per
table). Module tables ship inside their packages and are created only by the installer.

```
institutions     (id, name, code, contact fields, parent_id self-ref)
modules          (id, code, name, version, manifest JSON, status enabled|disabled,
                  installed_at/by, api_key_id)   ← no row = not installed
module_migrations(module_id, migration, batch)   ← per-module ledger for the admin UI
module_files     (module_id, source, target)     ← audit of copied files
patients         (the common registration record — name/identifiers/telecom/address/
                  maritalStatus/language/contact, laid out against FHIR R4 Patient;
                  institution_id + registered_unit_id/by/at = managingOrganization
                  + provenance. Holds nothing visit-shaped.)
components       (id, code, slug, name, view, props/requires/capabilities/routes JSON,
                  module_id NULL=core, status enabled|disabled)  ← reusable UI blocks
component_usages (component_id, module_code, view_name, blade_path, short_code,
                  box_label, terminology_category)   ← DERIVED, rewritten by the scanner
unit_templates   (id, name, code, module_id NULL=core, capabilities JSON, is_system)
view_templates   (id, name, code, blade_path, unit_template_id, module_id)
units            (id, name, institution_id, unit_template_id)
unit_views       (id, name, unit_id, view_template_id)
user_units       (user_id, unit_id)              ← pivot
user_views       (user_id, unit_view_id)         ← pivot
users            (standard + role admin|unit_admin|user, institution_id)
```

Module-owned tables (`pharmacy_stock`, `prescription_dispensings`,
`pharmacy_restock_logs` for GP; `surgery_cases` for ORTHO) reference core rows as
**plain ints — never FK constraints across the module/core boundary**.

### Key Models

- `Institution` — recursive `allChildren()` relationship for tree rendering
- `UnitView` — the bridge between a physical unit (e.g., "GMC Akurana") and a view template (e.g., "GMC Doctor View")
- `User::views()` → `belongsToMany(UnitView, 'user_views')` — a user's assigned clinical views

### Login Flow

`LoginController` inspects `$user->views` after auth:
- Admin → `/admin/dashboard`
- 1 view → `/clinical/{unitViewId}` directly
- Multiple views → `/clinical` (selection page)
- 0 views → error

### Clinical Pages

`ClinicalDashboardController::show(UnitView $unitView)` calls `view($viewTemplate->blade_path, [...])` where `blade_path` is a string like `clinical.gmc.doctor`. All 12 clinical blade files live under `resources/views/clinical/`.

### Frontend

All CSS/JS served from **local files** in `public/vendor/bootstrap/` and `public/vendor/bootstrap-icons/`. No Vite build. Re-run `php artisan app:publish-assets` to update after `npm install`.

### Reusable Components

Six clinical blocks exist once and are called by tag, not reimplemented per view.
Browsable at `/admin/components`; full guide in `docs/COMPONENTS.md`.

| Short code | Tag | Block |
|---|---|---|
| `PT-REG` | `<x-ohims.patient-registration />` | personal details + duplicate check + guardian branch |
| `BP-VITAL` | `<x-ohims.blood-pressure />` | BP capture, chart/table toggle across visits |
| `INV-LAB` | `<x-ohims.investigations />` | results grouped by test, chart per group |
| `DRG-CLINIC` | `<x-ohims.clinic-drugs />` | standing chart + change list + visit summary |
| `DRG-MGMT` | `<x-ohims.management-drugs />` | this visit's prescription + pharmacy availability |
| `TERM-BOX` | `<x-ohims.terminology-input />` | tag input bound to one terminology category |

- **A component owns only what is the same in every unit.** `PT-REG` is *personal details
  only* — who the patient is. Visit category, OPD number and admission vitals describe an
  **attendance**, which each unit template means differently (a pharmacy has no visit
  category, a surgical register no OPD number), so they stay with the caller and are passed
  into the component's **slot**, rendering as a second column inside the same form. No slot
  → personal details full width, which is what the edit page wants. The general rule: when
  a `showX` flag appears to switch a block off for one caller, that block wants to be a slot.
- **Registering ≠ admitting.** `/clinical/{unitView}/patients/new`
  (`clinical.patients.new`) is PT-REG alone: it writes the patient and **creates no visit
  and no queue entry**. Any module links to it, optionally with `?return=/some/path` to get
  the clerk back — a site-relative path only, or the parameter would be an open redirect.
  Success flashes `registered_patient_id`. `institution_id` / `registered_unit_id` /
  `registered_by` / `registered_at` are stamped once at creation and never rewritten by a
  later edit: correcting a name from another unit does not move where the patient was
  registered. Still exactly one `patients` table — a patient registered at the pharmacy is
  the same patient the clinic sees.
- **The registration record is FHIR R4 Patient, column by column.** `config/patients.php`
  holds the coded value sets (administrative-gender, HL7 v3 MaritalStatus, HL7 v3 RoleCode
  for the guardian relationship, BCP-47 for language) and is read by *both* the form's
  `<option>` lists and `Mapper::patient()`, so an option and the code it exports cannot
  drift. The mapper never invents a code — an unrecorded relationship emits `text` with no
  `coding` — and never emits an element nobody filled in, including an address carrying only
  the defaulted country. Only name, gender and address are required; the rest sit in an
  *Additional details* disclosure, because an uncoded patient is a valid patient.
- **The blades call, they do not implement.** `clinical/gmc/doctor/visit.blade.php` went
  from 4046 lines to ~670: what is left is the patient header, the allergy list and the
  End Visit action. Everything clinical is a tag. Fix the component, not the page.
- **`config/components.php` is the source of truth** for the core's components (as
  `config/fhir.php` is for the API surface); a module adds its own through the
  `components` key of its manifest, with the blade copied from `modules/<CODE>/components/`
  to `resources/views/components/ohims/` by a `copies` entry.
- **Usage is discovered, not declared.** `ComponentScanner` reads the blades for
  `<x-ohims.* />` and rewrites `component_usages` wholesale — a hand-edited row is
  overwritten by the next scan. Blade comments are stripped first, so a tag named in a
  comment is documentation, not a call site. Module views are read from the **package**,
  never from the installer's copies. `php artisan components:sync` (or the Rescan button);
  `ModuleInstaller::refresh()` runs it on install/enable/disable/uninstall.
- **`TERM-BOX` gets one row per input box, not per view** — each call site passes its own
  `code`, `label` and `category`, which is what makes the admin table read
  *id · module · input box · terminology table · short code*. Write one tag per box; a
  `@foreach` over boxes collapses five entries into one row of unresolved expressions.
- **Disabled ≠ removed.** A disabled component (or one owned by a disabled module) renders
  nothing while its tags stay in the blades. It cannot be disabled while an enabled
  component depends on it.
- **DRG-MGMT asks GP for stock over `ModuleApi::callSoft`**, never by querying
  `pharmacy_stock` — a direct cross-boundary query fatals the moment GP is uninstalled and
  its tables are dropped. No pharmacy, no availability column; prescribing is unaffected.

### Installable Modules

Package layout (source of truth; the installer copies from here into the app):

```
modules/<CODE>/
  module.json                ← manifest: code, version, unit_template+capabilities,
                               view_templates, copies map, seeders, api endpoints/consumes,
                               terminology boxes, reports, fhir mappers
  database/migrations/       → copied to database/migrations/modules/<code>/
  database/seeders/          → database/seeders/Modules/<CODE>/  (ns Database\Seeders\Modules\<CODE>)
  resources/views/           → resources/views/clinical/<code>/
  routes/web.php             → routes/modules/<code>.php  (declares its own route groups)
  src/                       → app/Modules/<CODE>/        (ns App\Modules\<CODE> — existing
                               PSR-4 App\ map picks it up, NO composer step at install)
```

- **Install** (`Admin/ModuleController` → `app/Services/Modules/ModuleInstaller.php`):
  copy files → `migrate --path` → register templates/terminology → run seeders → issue a
  `type=module` API key (plaintext shown once). **A fresh install lands switched OFF** —
  activation is a separate Enable click (CLI: `module:install <code> --enable`); a forced
  re-install keeps the current on/off state. Idempotent; `module:install <code>` is the
  CLI twin. Copy targets are **gitignored generated artifacts** — edit `modules/<CODE>/`
  and re-install, never the copies.
- **Disable vs Uninstall.** *Disable* is a status flip — files, tables and data all stay;
  the module vanishes from the launcher, unit/view creation, clinical dispatch
  (`clinical.module-disabled` blade), its routes and its API endpoints. *Uninstall*
  (`ModuleInstaller::uninstall`, `module:uninstall <code>`) fully reverses the install:
  `migrate:reset --path` drops the module's tables (data destroyed), every copied file is
  deleted, its templates/terminology/service key/registry row are removed, **and every
  unit built on the module's template is deleted too** (its unit_views, assignments and
  clinic_visits follow through the core FK cascades; patients always stay) — the card
  returns to "Not installed" and Install rebuilds it fresh. A fresh deployment starts
  with **no modules installed**.
- **Discovery** (`ModuleRegistry`) scans `modules/*/module.json`; a `modules` row exists
  only after install. The admin cards page shows GMC core + every discovered package;
  a card's detail page renders the package's full source (migrations, seeders, blades,
  routes, PHP) in code tabs *before* install.
- **Inter-module API** (the only way clinical data crosses the boundary): named endpoints
  in `ModuleApiRegistry` — core's from `config/modules.php`, a module's from its manifest.
  In-app calls go through `ModuleApi::call()/callSoft()` (in-process by default; HTTP self-
  calls would deadlock single-worker XAMPP), and the same endpoints are served over HTTP at
  `/api/modules/{module}/{endpoint}` behind `apikey` auth + per-endpoint scopes — set
  `MODULES_API_DRIVER=http` to send in-app calls over the wire instead. Example: the GMC
  doctor's stock badge is `ModuleApi::callSoft('gp', 'stock.availability', ...)`, and the GP
  pharmacist reads queue/prescriptions via `core.visits.*`. Fail-soft everywhere: an absent
  pharmacy must never break prescribing.
- **Capabilities, not code checks.** `unit_templates.capabilities` (queue, prescribing,
  bp_trends, inv_charts, pharmacy_dispense, surgical_register) + `hasCapability()` replace
  `code === 'GMC'` branching. DC/GI are views-only modules that reuse the core clinical
  controllers (capability consumption, not data access).
- **`route:cache` must not be used** — module routes are DB-conditional; the installer runs
  `route:clear` after every change.
- Module extension points ride the manifest: `reports` (reports page), `fhir.resources`
  (e.g. ORTHO's `Procedure` mapper — served and advertised in the CapabilityStatement only
  while enabled).

### Seed Data

**Core seeds only GMC** (`CoreTemplateSeeder`): unit template + doctor/clerk/nurse views.
Module templates/views are registered by the installer from each manifest. `DemoSeeder`
seeds the core demo graph, skips units/users of uninstalled modules, then runs each enabled
module's `demo_seeder` (GP stock, ortho cases).

Admin creates *instances*: institutions → units → unit_views → assign to users.

**Coded terminology (~380 coded terms):** every box bound to a code system is seeded by a
subclass of `CodedTerminologySeeder`, which refuses to write a code into a box bound to a
different system and seeds a term uncoded rather than invent a code for it. `DemoSeeder`
calls these seeders instead of listing those terms itself — otherwise a demo reset would
replace coded terms with uncoded copies.

| Box | System | Seeder |
|-----|--------|--------|
| Presenting Complaints | ICD-10-CM | `PresentingComplaintSeeder` |
| Past Medical History | ICD-10-CM | `PastMedicalHistorySeeder` |
| Working + Differential Diagnosis | ICD-10-CM | `DiagnosisSeeder` (one list, both boxes) |
| Menstrual History | ICD-10-CM | `MenstrualHistorySeeder` |
| Past Surgical History | **ICD-9-CM procedures** | `PastSurgicalHistorySeeder` |
| Investigations | **LOINC** | `InvestigationSeeder` |
| 6 examination findings boxes | ICD-10-CM | `ExaminationFindingSeeder` |

The term is clinic wording, the mapping display is the official name — "Fits" is stored under
R56.9 *Unspecified convulsions*. Codes match what the box records: a complaint is a symptom
(fever is R50.9, never A90 Dengue), a diagnosis is a disease, an investigation is a question
(LOINC, not ICD).

**Why the odd systems.** ICD-10-CM has no procedure codes — its nearest offer is a status code
("acquired absence of gallbladder"), which records the aftermath and loses the operation. ICD-10-PCS
has no free lookup service and its codes fix the operative approach and device, which a history
line ("Appendicectomy, 2015") does not know; ICD-9-CM Volume 3 is published, freely searchable,
and sits at exactly the granularity a history is written at.

**Uncoded is a real state, and ~110 terms are in it.** ICD-10-CM classifies disease: it codes
abnormality and is silent on normality, so "Hepatomegaly" is R16.0 while "Soft, non-tender abdomen"
stays uncoded. Findings whose only ICD-10-CM home is a wastebasket code (crepitations, reduced air
entry and a dull percussion note all collapse into R09.89) are left uncoded too — exporting three
different findings under one code meaning "something respiratory" looks like meaning and carries
none. SNOMED CT is where physical findings belong; when it is licensed here the boxes can be
rebound without touching the terms.

Every code was verified against the NLM Clinical Table Search Service before being written down.

### Ortho Unit (arthroplasty register — ORTHO module)

An ORTHO unit ("Orthopedic Clinic - surgery register") runs a surgery register instead of a
queue. The whole feature ships as the ORTHO module (`modules/ORTHO/`): `SurgeryCase` model,
`OrthoController`, blades, the `surgery_cases` migration, the monthly register report and
the FHIR `Procedure` mapper. `surgery_cases` holds one arthroplasty case (THR/TKR/TSR) per
patient, linked to the shared `patients` table — demographics live on the patient, surgical
fields on the case.

- The **New surgery case** modal either picks an existing patient or registers a new one
  inline, using the same fields and the same NIC/mobile duplicate check as
  `clinical/patients/register`. Case fields are validated *before* the patient is created,
  so a rejected case never leaves an orphan patient record.

- Registration numbers are `TYPE/NNN/YYYY` (e.g. `TKR/001/2026`), unique per type+year and
  assigned under a lock in `SurgeryCase::createWithRegNo()`. Number and type are permanent.
- **Ortho doctor view** — register cases, edit them, mark surgery done (date cannot be future).
- **Ortho nurse view** — read-only register, except ticking referrals/investigations with dates.
- Cases are scoped to the unit; a case is unreachable from a view on another unit.

### Reports

Every report is generated *for one unit*, so `/reports` asks which one before offering
anything. The options are the user's own units (`user_units`); an admin holds no unit
assignments and falls back to their institution's units. One unit auto-selects, none shows
an empty state. The chosen unit rides in `?unit_id=` and scopes the whole page.

`ReportController::requireUnit()` re-resolves that id against the user's units on every
print action and 403s otherwise — the id comes from a form field, so a user must not be
able to print another unit's data by editing it.

The **clinic confirmation letter** is a signed clinical document: it names the unit in the
letterhead and body, and signs with the generating doctor (`Auth::user()`) — name,
specialty, qualification, registration number — not a generic "Medical Officer In Charge".

Module reports (the ortho monthly register) register their own `/reports/...` route from
the module's routes file; the reports index shows them only when the unit's template
matches *and* `Route::has()` confirms the module is enabled.

### Standards Coding (interoperability)

Local concepts carry standard codes so records mean the same thing outside this system.
Drugs are coded to **RxNorm**, terminology terms to **ICD-10-CM** or **LOINC**.

```
concept_mappings (mappable_type, mappable_id, system, code, display, is_primary)
                 ↑ polymorphic — one row = one FHIR Coding
rxnorm_concepts  (rxcui, name, tty)   ← local mirror, `php artisan rxnorm:sync`
terminology_categories.code_system     ← which system a box's terms are coded to
```

- **One mapping table, not a column per system.** `concept_mappings` is polymorphic, so
  `drug_names` and `terminology_terms` share it and a concept can hold several codings.
  `HasConceptMappings` (in `app/Models/Concerns/`) provides `addMapping()`, `isCoded()`
  and `toCodeableConcept()`, which emits a **FHIR CodeableConcept** — system URIs live
  in `config/terminology.php`, not at the export site.

- **Coding is never mandatory.** A drug or term always saves; if no code is picked it is
  flagged `uncoded` and can be mapped later from the list. A terminology server being
  down must not stop an admin working, so `NlmLookup` returns `[]` on failure rather
  than throwing.

- **RxNorm is mirrored, ICD-10/LOINC are queried live.** RxNav has no ingredient-level
  prefix search, but hands over the whole concept list in one request — so it is mirrored
  into `rxnorm_concepts` and searched in-DB (which also means drug entry survives an
  internet outage). The NLM Clinical Table API *is* built for type-ahead, so it is called
  live and cached. Neither service needs an API key. (WHO's ICD-11 API would need OAuth
  credentials; ICD-10-CM via NLM avoids that.)

- **A box bound to no system stays free text** — durations, instructions and examination
  findings have no published code system that fits. `TerminologyController::store()`
  drops a code posted at such a box rather than storing it.

- Which box uses which system is seeded from `config/terminology.php` (`category_defaults`)
  and is editable per box; custom boxes pick a system when created.

### Interoperability — the FHIR API

`/admin/interoperability` issues API keys and documents the integration; `/fhir/*` is the
**FHIR R4 API** other systems (HHIMS, OpenMRS, any HIS) pull from. This is what the coding
above exists for — RxNorm/ICD-10/LOINC codes ride out on the resources.

```
routes/fhir.php              ← mounted at /fhir, stateless (no session, no CSRF)
config/fhir.php              ← the API surface: resources, scopes, search params
app/Support/Fhir/Mapper.php  ← records → FHIR resources
app/Support/Fhir/TerminologyCoder.php ← free text → coded CodeableConcept
api_keys (name, key_prefix, key_hash, scopes, expires_at, revoked_at)
```

- **Read-only, deliberately.** Accepting records would need patient-matching and merge
  rules that do not exist, and a half-built write path is worse than none. The
  CapabilityStatement says so (`read` + `search-type` only).

- **`config/fhir.php` is the single source of truth.** The CapabilityStatement at
  `/fhir/metadata`, the admin endpoint reference and the scope picker are all generated
  from it, so they cannot drift — which is how integration docs usually become lies.

- **Keys are hashed (sha256), never stored.** The plaintext is shown once on creation.
  `key_prefix` is kept in clear so a key is identifiable in the UI without being
  reconstructable. One scope per resource (`patient.read`, `condition.read`, …), enforced
  per route by `apikey:` middleware.

- **`GET /fhir/Patient/{id}/$everything`** is the call integrators actually want: the whole
  record — encounters, conditions, observations, prescriptions, allergies, procedures — in
  one Bundle. Without it, syncing one patient means six searches.

- **Uncoded concepts return `text` with no `coding`.** Valid FHIR and honest: it says
  "this is what was written, nobody has said what it means". Never fabricate a code.

- Conditions and Observations are **derived from visit notes**, not stored as rows, so
  their search endpoints require a `patient` parameter (400 otherwise) and their ids are
  derived (`{noteId}-{category}-{index}`).

- Errors are always an `OperationOutcome`, never HTML: 401 bad/revoked/expired key,
  403 missing scope, 404 unknown id, 400 missing required param, 429 throttled
  (300 req/min per key).

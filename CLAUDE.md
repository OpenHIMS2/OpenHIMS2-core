# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

OpenHIMS2 — Health Information Management System. Laravel 10.10, MySQL (`phims` DB), XAMPP.
Admin login: `admin@phims.lk` / `password`

## Setup Commands

```bash
# 1. Install dependencies (run once)
npm install bootstrap bootstrap-icons

# 2. Copy Bootstrap to public/vendor/ (run once, or after npm install)
php artisan app:publish-assets

# 3. Migrate and seed (admin user + static templates)
php artisan migrate:fresh --seed

# 4. Mirror the RxNorm concept list (needed before drugs can be coded)
php artisan rxnorm:sync

# 5. Serve (or use XAMPP at http://localhost/OpenHIMS2 — the root .htaccess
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

```
institutions   (id, name, parent_id self-ref)
unit_templates (id, name, code)               ← seeded, static
view_templates (id, name, code, blade_path, unit_template_id) ← seeded, static
units          (id, name, institution_id, unit_template_id)
unit_views     (id, name, unit_id, view_template_id)
user_units     (user_id, unit_id)             ← pivot
user_views     (user_id, unit_view_id)        ← pivot
users          (standard + role, institution_id)
```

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

### Static Seed Data

**Unit Templates:** GMC, DC, GI, GP, ORTHO, OFFICE
**View Templates (14):** GMC (doctor/clerk/nurse), DC (doctor/clerk/nurse), GI (doctor/clerk/nurse), GP (pharmacist/clerk), Ortho (doctor/nurse), Office (staff)

Admin creates *instances* of these: institutions → units → unit_views → assign to users.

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

### Ortho Unit (arthroplasty register)

An ORTHO unit ("Orthopedic Clinic - surgery register") runs a surgery register instead of a
queue. `surgery_cases` holds one arthroplasty case (THR/TKR/TSR) per patient, linked to the
shared `patients` table — demographics live on the patient, surgical fields on the case.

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

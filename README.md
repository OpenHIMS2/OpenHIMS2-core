# OpenHIMS2 — Open Health Information Management System.

A free, open-source Health Information Management System built with **Laravel 10** and **MySQL**. Designed for multi-clinic hospital networks, it supports patient registration, clinical workflows (Doctor → Nurse → Pharmacist), drug prescriptions, pharmacy stock management, medical terminology autocomplete, and a fully dynamic clinical page builder.

**OpenHIMS2 is built to interoperate.** Clinical concepts are bound to international standards — drugs to **RxNorm**, diagnoses to **ICD-10-CM**, investigations to **LOINC** — and exposed through a **FHIR R4 API** that other hospital systems (**HHIMS**, **OpenMRS**, any HIS) can read directly. See [Interoperability & the FHIR API](#interoperability--the-fhir-api).

---

## Table of Contents

1. [Features](#features)
2. [Requirements](#requirements)
3. [Installation](#installation)
4. [First-Time Setup (Admin)](#first-time-setup-admin)
   - [1. Create Institutions](#1-create-institutions)
   - [2. Create Units](#2-create-units)
   - [3. Create Unit Views](#3-create-unit-views)
   - [4. Create Users & Assign Views](#4-create-users--assign-views)
   - [5. Manage Drugs & Defaults](#5-manage-drugs--defaults)
   - [6. Manage Terminology](#6-manage-terminology)
5. [**Interoperability & the FHIR API**](#interoperability--the-fhir-api)
   - [Standards Coding](#standards-coding)
   - [Issuing an API Key](#issuing-an-api-key)
   - [FHIR Endpoints](#fhir-endpoints)
   - [Connecting OpenMRS](#connecting-openmrs)
   - [Connecting HHIMS](#connecting-hhims)
   - [Connecting any other HIS](#connecting-any-other-his)
6. [Daily Clinical Use](#daily-clinical-use)
   - [Clerk Workflow](#clerk-workflow)
   - [Doctor Workflow](#doctor-workflow)
   - [Nurse Workflow](#nurse-workflow)
   - [Pharmacist Workflow](#pharmacist-workflow)
7. [Advanced: Custom Unit Templates](#advanced-custom-unit-templates)
8. [Advanced: Custom View Templates & Clinical Pages](#advanced-custom-view-templates--clinical-pages)
9. [Advanced: Custom Terminology Boxes](#advanced-custom-terminology-boxes)
10. [Advanced: Using Terminology in Blade Views](#advanced-using-terminology-in-blade-views)
11. [Database Schema](#database-schema)
12. [Testing](#testing)
13. [License](#license)

---

## Features

### Interoperability

- **FHIR R4 API** — nine resources (Patient, Encounter, Condition, Observation, MedicationRequest, AllergyIntolerance, Procedure, Organization, Medication) served at `/fhir`
- **`$everything`** — pull a patient's entire record in one Bundle
- **Standards coding** — RxNorm for drugs, ICD-10-CM for diagnoses, LOINC for investigations and vitals
- **API key management** — scoped, hashed, revocable keys issued from the admin panel
- **Self-documenting** — a live FHIR CapabilityStatement at `/fhir/metadata`, plus an in-app integration guide

### Clinical

- Multi-clinic, multi-institution hierarchy
- Role-based access: Admin and Clinical staff
- Patient registration with duplicate detection (NIC / mobile)
- Queue management per clinic per day
- Doctor visit notes: complaints, history, examination, investigations, drugs, allergies, BP readings
- Orthopaedic arthroplasty register (THR/TKR/TSR) with permanent registration numbers
- Pharmacist stock management with low-stock alerts and expiry tracking
- Prescription dispensing with audit trail

### Extensibility

- **Dynamic Unit Templates** — add custom clinic types from the admin UI (no code changes)
- **Dynamic View Templates** — add custom clinical views from the admin UI; blade file auto-scaffolded with full developer guide
- **Dynamic Terminology Boxes** — add custom terminology categories from the admin UI; slug immediately usable in clinical pages
- Medical terminology autocomplete (19 built-in + unlimited custom categories)
- Drug name master list with dose/frequency defaults
- Clinic confirmation letters and monthly reports
- Fully local frontend (Bootstrap 5 + Bootstrap Icons, no CDN dependency)

---

## Requirements

| Component | Version |
|-----------|---------|
| PHP | 8.1+ |
| Laravel | 10.x |
| MySQL / MariaDB | 10.4+ |
| Node.js | 16+ (for `npm install` only) |
| Composer | 2.x |

**Recommended:** XAMPP (Apache + MySQL + PHP bundled).

---

## Installation

### Option A — Fresh Laravel Install (Recommended)

```bash
# 1. Clone the repository
git clone https://github.com/your-org/openhims2.git
cd openhims2

# 2. Install PHP dependencies
composer install

# 3. Install frontend dependencies (Bootstrap + Icons)
npm install bootstrap bootstrap-icons

# 4. Copy Bootstrap to public/vendor/ (no Vite build needed)
php artisan app:publish-assets

# 5. Create your environment file
cp .env.example .env
php artisan key:generate

# 6. Configure your database in .env
#    DB_DATABASE=phims
#    DB_USERNAME=root
#    DB_PASSWORD=

# 7. Run migrations and seed default data
php artisan migrate:fresh --seed

# 8. Mirror the RxNorm drug dictionary (needed before drugs can be coded)
php artisan rxnorm:sync
# → Mirrored 23401 RxNorm concepts.

# 9. Start the development server
php artisan serve
# → http://127.0.0.1:8000
```

### Option B — Using XAMPP (Windows)

```bash
# Place project in H:\xampp\htdocs\openhims2
# Access via: http://localhost/openhims2      ← note: no /public

# In .env set:
# APP_URL=http://localhost/openhims2
# DB_HOST=127.0.0.1
# DB_DATABASE=phims
# DB_USERNAME=root
# DB_PASSWORD=

composer install
npm install bootstrap bootstrap-icons
php artisan app:publish-assets
php artisan migrate:fresh --seed
php artisan rxnorm:sync
```

> **No `/public` in the URL.** A root `.htaccess` rewrites requests into `public/`, and
> `public/index.php` corrects the base path Apache reports. Old `/public/...` links are
> permanently redirected to the clean URL. Only `public/` is web-exposed — `.env`,
> `vendor/` and `storage/` stay unreachable.

### Option C — Import from database.sql

The `database.sql` file in this repository contains the full schema, system seed data, and demo data.

```bash
# 1. Create database
mysql -u root -p -e "CREATE DATABASE phims CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Import schema + seed data
mysql -u root -p phims < database.sql

# 3. Create the admin user
php artisan db:seed --class=AdminSeeder
```

---

## First-Time Setup (Admin)

After installation, log in at `/` with:

```
Email:    admin@phims.lk
Password: password
```

> **Change this password immediately** via Admin → Profile.

---

### 1. Create Institutions

**Admin → Institution Hierarchy**

Institutions represent your physical locations. They support a **parent-child hierarchy**:

```
National Department of Health       ← top-level institution
  └─ Northern Regional Authority    ← child
       └─ St. George's Hospital     ← leaf (where units live)
```

Fields:
- **Name** — full institution name
- **Code** — short identifier (e.g., `GMC-AKR`)
- **Parent Institution** — leave blank for top-level
- Email, phone, address (optional)

  [![Screenshot-2026-04-28-111526.png](https://i.postimg.cc/4dF1dsqK/Screenshot-2026-04-28-111526.png)](https://postimg.cc/jwPf30sK)

---

### 2. Create Units

**Admin → Unit Management**

A **Unit** is a physical clinic room/ward within an institution. Each unit is typed by a **Unit Template** (e.g., GMC, DC, GP).

Fields:
- **Unit Name** — e.g., `City General Clinic`
- **Unit Number** — optional identifier
- **Institution** — which institution this unit belongs to
- **Unit Template** — the clinic type

| Unit Template | Code | Typical use |
|---------------|------|-------------|
| General Medical Clinic | GMC | OPD / clinic consultations |
| Dental Clinic | DC | Dental consultations |
| General Inward | GI | Ward/inpatient |
| General Pharmacy | GP | Pharmacy dispensing |
| Orthopedic Clinic | ORTHO | Arthroplasty surgery register (THR/TKR/TSR) |
| Office | OFFICE | Admin / staff |

Custom unit templates (created via Admin → Unit Templates) also appear here.
[![Screenshot-2026-04-28-111621.png](https://i.postimg.cc/k4hy4qzq/Screenshot-2026-04-28-111621.png)](https://postimg.cc/KkBTpSmH)

---

### 3. Create Unit Views

**Admin → View Management**

A **Unit View** is an instance of a role-view at a specific unit.

**Steps:**
1. Select the Unit
2. Select the View Template (role-based view for that unit type)
3. Give it a name (e.g., `City General Clinic — Doctor`)
4. Save

Available built-in View Templates per Unit Template:

| Unit Template | Available View Templates |
|---------------|--------------------------|
| GMC | Doctor View, Clerk View, Nurse View |
| DC | Doctor View, Clerk View, Nurse View |
| GI | Doctor View, Clerk View, Nurse View |
| GP | Doctor View, Pharmacist View, Clerk View |
| ORTHO | Doctor View, Nurse View |
| OFFICE | Staff View |

Custom view templates (created via Admin → View Templates) also appear here.
[![Screenshot-2026-04-28-111636-Copy.png](https://i.postimg.cc/mDrwBtXG/Screenshot-2026-04-28-111636-Copy.png)](https://postimg.cc/d7zd9tcW)

---

### 4. Create Users & Assign Views

**Admin → User Management**

Fields:
- **Name, Email, Password** — login credentials
- **Role** — `admin` (full admin access) or `user` (clinical access)
- **Institution** — the user's home institution
- **Units** — which physical units this user can access
- **Views** — which Unit Views this user can see (determines the clinical pages shown at login)

**Important:** A clinical user must have at least one View assigned to log in.

**Login behavior:**
- 1 view → lands directly on that view's clinical page
- Multiple views → presented with a selection screen
- Admin role → always goes to `/admin/dashboard`

The form is AJAX-driven: selecting an Institution auto-loads its Units; selecting Units auto-loads available Views.
[![Screenshot-2026-04-21-224805.png](https://i.postimg.cc/MTrYTqNM/Screenshot-2026-04-21-224805.png)](https://postimg.cc/CBk8rTFS)

---

### 5. Manage Drugs & Defaults

**Admin → Drug Management**

#### Adding Drug Names — with RxNorm coding

Type into **Add New Drug** and the field searches **RxNorm** as you type, showing each
candidate with its RXCUI and type (`IN` = ingredient, `BN` = brand):

```
metfor│
  ┌──────────────────────────────────────────────┐
  │ metformin                    IN      6809    │
  │ metformin hydrochloride      PIN   235743    │
  └──────────────────────────────────────────────┘
```

Pick one and the drug is saved **with its RxNorm mapping**. Every drug in the list then
shows either its code or an `uncoded` badge, and the 🔗 button maps one later.

> **Coding is never mandatory.** A drug always saves. If no code is picked — the terminology
> server is unreachable, or the drug genuinely has no RxNorm concept (a local ayurvedic
> preparation, say) — it is flagged `uncoded` and can be mapped whenever you like.

The RxNorm dictionary is **mirrored locally** (`php artisan rxnorm:sync`, ~23,000 concepts),
so drug entry keeps working with no internet connection.

#### Setting Drug Defaults

Click **Set Default** to pre-fill prescribing defaults:

| Field | Options |
|-------|---------|
| Type | Oral, S/C, IM, IV, S/L, Syrup, MDI, DPI, Suppository, LA |
| Dose | Numeric value |
| Unit | mg, g, mcg, ml, tabs, item |
| Frequency | mane, nocte, bd, tds, daily, EOD, SOS |
| Duration | Number of days |

When a doctor searches for this drug, these defaults auto-fill the prescription form.
[![Screenshot-2026-04-28-111709.png](https://i.postimg.cc/vBSvBbjk/Screenshot-2026-04-28-111709.png)](https://postimg.cc/7G0zt8qn)

---

### 6. Manage Terminology

**Admin → Terminology**

Terminology terms provide autocomplete suggestions in clinical forms. Terms are grouped into **boxes** (categories).

#### Coded boxes vs free-text boxes

Each box is bound to the code system that fits it. A box with a bound system searches that
system when you add a term and stores the code alongside it:

| Box | Bound to | Why |
|-----|----------|-----|
| `presenting_complaints` | **ICD-10-CM** | Symptoms and complaints |
| `past_medical_history` | **ICD-10-CM** | Diagnosed conditions |
| `differential_diagnosis` | **ICD-10-CM** | Diagnoses |
| `working_diagnosis` | **ICD-10-CM** | Diagnoses |
| `investigations` | **LOINC** | Lab and imaging tests |
| *all other boxes* | *free text* | Durations, instructions and examination findings have **no published code system that fits them** — coding them would mean inventing codes |

A coded box shows an `ICD-10-CM` / `LOINC` badge; a free-text box shows a `free text` badge
and keeps a plain input. You can rebind any box, and custom boxes pick a system when created.

#### Built-in boxes (19 system boxes, protected)

| Slug | Display Name | Coded to |
|------|-------------|----------|
| `presenting_complaints` | Presenting Complaints | ICD-10-CM |
| `past_medical_history` | Past Medical History | ICD-10-CM |
| `differential_diagnosis` | Differential Diagnosis | ICD-10-CM |
| `working_diagnosis` | Working Diagnosis | ICD-10-CM |
| `investigations` | Investigations | LOINC |
| `complaint_durations` | Complaint Durations | free text |
| `past_surgical_history` | Past Surgical History | free text |
| `social_history` | Social History | free text |
| `menstrual_history` | Menstrual History | free text |
| `general_looking` | General Looking | free text |
| `cardiology_findings` | Cardiology Examination Findings | free text |
| `respiratory_findings` | Respiratory Examination Findings | free text |
| `abdominal_findings` | Abdominal Examination Findings | free text |
| `neurological_findings` | Neurological Examination | free text |
| `dermatological_findings` | Dermatological Findings | free text |
| `diabetes_instructions` | Diabetes Instructions | free text |
| `hypertension_instructions` | Hypertension Instructions | free text |
| `dyslipidemia_instructions` | Dyslipidemia Instructions | free text |
| `general_instructions` | General Instructions | free text |

#### Adding terms

Type in the "Add new term…" box within any category card. In a **coded box** the field
searches the bound code system:

```
asthma│                                    (working_diagnosis → ICD-10-CM)
  ┌────────────────────────────────────────────────────┐
  │ Unspecified asthma, uncomplicated       J45.909    │
  │ Other asthma                            J45.998    │
  │ Eosinophilic asthma                     J82.83     │
  └────────────────────────────────────────────────────┘
```

Pick one and the term is saved with its code. As with drugs, coding is optional — a term
with no match saves as `uncoded` and can be mapped later with the 🔗 button.

#### Adding custom terminology boxes

Click **Add Custom Box** (top-right) → enter a name (slug is auto-generated) → choose a
**code system** (or leave it free text) → Create Box.
Your new box appears immediately with its slug displayed. See [Advanced: Custom Terminology Boxes](#advanced-custom-terminology-boxes) for how to wire it into a clinical page.

#### Implementation Guide

Click **Implementation Guide** (top-right) for ready-to-copy code snippets showing how to embed any terminology box in a clinical blade file.

[![Screenshot-2026-04-28-111743-Copy-Copy-Copy.png](https://i.postimg.cc/j5kh5t91/Screenshot-2026-04-28-111743-Copy-Copy-Copy.png)](https://postimg.cc/S2C91FmL)

---

## Interoperability & the FHIR API

**Admin → Interoperability**

OpenHIMS2 exposes its clinical data as **FHIR R4** so other hospital systems can read it
without a custom integration for each one. This is what the standards coding above exists
for: a prescription leaves OpenHIMS as RxNorm `6809`, not as the word "Metformin".

```
┌─────────────┐                                    ┌──────────────┐
│   OpenMRS   │ ──┐                             ┌─ │    RxNorm    │ drugs
├─────────────┤   │   GET /fhir/Patient/42/     │  ├──────────────┤
│    HHIMS    │ ──┼──▶     $everything      ────┼─ │  ICD-10-CM   │ diagnoses
├─────────────┤   │   Authorization: Bearer …   │  ├──────────────┤
│   Any HIS   │ ──┘         (FHIR R4)           └─ │    LOINC     │ investigations
└─────────────┘                                    └──────────────┘
```

> **The API is read-only, deliberately.** It exposes what OpenHIMS holds; it does not accept
> records from outside. Ingestion needs patient-matching and merge rules that do not exist
> yet, and a half-built write path silently corrupts data. The CapabilityStatement advertises
> `read` and `search-type` only, so clients know this upfront.

---

### Standards Coding

| Resource | Coded to | Source |
|----------|----------|--------|
| `MedicationRequest` | **RxNorm** | Drug mapped in Drug Management |
| `Condition` | **ICD-10-CM** | Term mapped in Terminology Management |
| `Observation` (vitals) | **LOINC** | Fixed codes — BP `85354-9`, height `8302-2`, weight `29463-7` |
| `Observation` (labs) | **LOINC** | Investigation term mapped in Terminology Management |
| `AllergyIntolerance` | *not coded* | Allergen is free text — we do not claim otherwise |

A coded prescription goes out like this:

```json
{
  "resourceType": "MedicationRequest",
  "medicationCodeableConcept": {
    "coding": [{
      "system":  "http://www.nlm.nih.gov/research/umls/rxnorm",
      "code":    "6809",
      "display": "metformin"
    }],
    "text": "Metformin"
  },
  "dosageInstruction": [{ "text": "500 mg bd 30 days", "route": { "text": "Oral" } }]
}
```

**An unmapped concept still returns a valid resource** — but with `text` and no `coding`:

```json
{ "medicationCodeableConcept": { "text": "Ayurvedic Paste" } }
```

That is honest, not broken. It says *"this is what was written; nobody has said what it
means"*. A code is never fabricated. Your importer decides whether to accept, queue for
review, or reject such a resource.

> ⚠️ **A FHIR API over uncoded free text interoperates with nothing.** The Interoperability
> page shows a coverage bar for both dictionaries and warns you when coding is thin. Map your
> drugs and terms *before* going live with an integration.

---

### Issuing an API Key

**Admin → Interoperability → API Keys**

1. **Name** the system that will use it (e.g. `OpenMRS bridge — Kandy`), so a key can be
   revoked later without guesswork
2. Tick the **scopes** it needs — one per resource
3. Optionally set an **institution** (for audit) and an **expiry date**
4. **Generate key**

```
ohims_a1b2c3d4_XkP9…                    ← shown once, then never again
```

Only a **SHA-256 hash** is stored, so a stolen database yields no working credentials. The
prefix (`ohims_a1b2c3d4_`) is kept in clear so a key stays identifiable in the UI and in
logs without being reconstructable. If an integrator loses their key, issue a new one and
revoke the old.

**Scopes** — grant only what the integration needs. An appointment bridge has no business
reading prescriptions.

| Scope | Grants |
|-------|--------|
| `patient.read` | Patient — demographics |
| `encounter.read` | Encounter — clinic visits |
| `condition.read` | Condition — complaints & history |
| `observation.read` | Observation — vitals & investigations |
| `medicationrequest.read` | MedicationRequest — prescriptions |
| `allergyintolerance.read` | AllergyIntolerance — allergies |
| `procedure.read` | Procedure — surgery register |
| `organization.read` | Organization — institutions |
| `medication.read` | Medication — drug dictionary |

Keys can be **revoked** (refused immediately, audit trail kept) or deleted. The list shows
each key's **last used** time, so a live integration is distinguishable from a forgotten key.

---

### FHIR Endpoints

Base URL: `http://your-host/openhims2/fhir`

Authenticate with `Authorization: Bearer <key>`, or `X-API-Key: <key>` for clients that
cannot set an Authorization header.

```bash
# 1. Discover what this server supports — no key required
curl http://localhost/openhims2/fhir/metadata

# 2. Find a patient by NIC
curl -H "Authorization: Bearer $KEY" \
     "http://localhost/openhims2/fhir/Patient?identifier=198512345678"

# 3. Pull that patient's ENTIRE record in one call
curl -H "Authorization: Bearer $KEY" \
     "http://localhost/openhims2/fhir/Patient/42/\$everything"
```

| Resource | Endpoints | Search params | Scope |
|----------|-----------|---------------|-------|
| **Patient** | `/Patient`, `/Patient/{id}`, `/Patient/{id}/$everything` | `identifier`, `name`, `gender`, `birthdate` | `patient.read` |
| **Encounter** | `/Encounter`, `/Encounter/{id}` | `patient`, `date` | `encounter.read` |
| **Condition** | `/Condition` | `patient` *(required)* | `condition.read` |
| **Observation** | `/Observation` | `patient` *(required)* | `observation.read` |
| **MedicationRequest** | `/MedicationRequest`, `/MedicationRequest/{id}` | `patient` | `medicationrequest.read` |
| **AllergyIntolerance** | `/AllergyIntolerance` | `patient` | `allergyintolerance.read` |
| **Procedure** | `/Procedure`, `/Procedure/{id}` | `patient` | `procedure.read` |
| **Organization** | `/Organization`, `/Organization/{id}` | `name` | `organization.read` |
| **Medication** | `/Medication` | `code` | `medication.read` |
| **metadata** | `/metadata` | — | *none — public* |

All searches accept `_count` (max 200) and `page`. Bundles carry `link[relation=next]`.

> **Use `$everything`.** It returns the patient plus every encounter, condition, observation,
> prescription, allergy and procedure in a single Bundle. Without it, syncing one patient
> means six separate searches.

**`Condition` and `Observation` require a `patient` parameter** (400 otherwise). They are
derived from visit notes rather than stored as standalone rows, so an unscoped search would
have to walk every note in the system.

#### Errors

Every failure is a FHIR `OperationOutcome` — never an HTML error page:

```json
{
  "resourceType": "OperationOutcome",
  "issue": [{
    "severity":    "error",
    "code":        "forbidden",
    "diagnostics": "This API key does not hold the 'condition.read' scope."
  }]
}
```

| Status | Meaning |
|--------|---------|
| `401` | No key, unknown key, or a revoked/expired one |
| `403` | Valid key, but missing the scope this resource needs |
| `404` | Unknown resource id |
| `400` | A required search parameter is missing |
| `429` | Rate limited — **300 req/min per key**. Honour `Retry-After` |

---

### Connecting OpenMRS

OpenMRS speaks FHIR R4 natively via its **fhir2** module, so no translation layer is needed —
it consumes these resources directly, and the RxNorm/ICD-10 codings survive the trip intact.

1. Install the `fhir2` module (Administration → Manage Modules)
2. Issue a key with `patient.read`, `encounter.read`, `condition.read`, `observation.read`,
   `medicationrequest.read`
3. Have your sync task call `$everything` per patient and map the Bundle into OpenMRS's own
   FHIR endpoints
4. **Match patients on the NIC identifier** (`http://moh.gov.lk/nic`) — never on name

```bash
curl -H "Authorization: Bearer $KEY" \
     "http://localhost/openhims2/fhir/Patient/42/\$everything" \
  | jq '.entry[].resource'
```

---

### Connecting HHIMS

HHIMS is a PHP/MySQL system with no FHIR layer, so it needs a small bridge script. It can
use the simpler `X-API-Key` header.

```php
// bridge.php — pull today's visits into HHIMS
$ch = curl_init("http://localhost/openhims2/fhir/Encounter?date=" . date('Y-m-d'));
curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-API-Key: " . $key]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$bundle = json_decode(curl_exec($ch), true);

foreach ($bundle['entry'] as $entry) {
    $enc       = $entry['resource'];
    $patientId = str_replace('Patient/', '', $enc['subject']['reference']);
    // … upsert into HHIMS, matching on the patient's NIC
}
```

- Page with `_count` and `page`; the Bundle's `link[relation=next]` gives the next URL directly
- Resolve a drug to your own dictionary with `/Medication?code=6809` (the RxNorm code)
- Store the **NIC** as your matching key — the numeric `Patient/{id}` is local to OpenHIMS and
  means nothing in HHIMS

---

### Connecting any other HIS

1. **Read `/metadata` first.** It is generated from the live configuration, so it is never out
   of date. Do not hard-code the resource list from this README.
2. **Match on identifiers, never on names.** Use the NIC (`http://moh.gov.lk/nic`) or the PHN.
   Two patients share a name far more often than anyone expects.
3. **Treat `Patient/{id}` as opaque.** It is OpenHIMS's internal id — stable here, meaningless
   elsewhere.
4. **Handle uncoded concepts explicitly.** Decide up front whether a resource with `text` but
   no `coding` is imported, queued for review, or rejected.
5. **Expect `OperationOutcome` on every error.** Never parse the response body as HTML.

The **Integration Guide** tab on the Interoperability page carries this same documentation
in-app, with copy-to-clipboard snippets.

---

## Daily Clinical Use

### Clerk Workflow

1. **Register a new patient**: Click `Register Patient` → fill in Name, DOB/Age, Gender, NIC, Mobile, Address → Save.
2. **Add patient to queue**: Click `Add to Queue` → select visit category:
   - **OPD** — general outpatient (OPD number, height, weight, BP)
   - **New Clinic Visit** — first attendance (clinic number assigned)
   - **Recurrent Clinic Visit** — follow-up
   - **Urgent** — priority case
3. **Monitor queue**: All patients waiting, in-progress, and visited today.
4. **Reset queue**: At end of day to start fresh the next morning.

   [![Screenshot-2026-04-21-222812.png](https://i.postimg.cc/qqPXsQpj/Screenshot-2026-04-21-222812.png)](https://postimg.cc/5QmC1BYC)
   [![Screenshot-2026-04-21-222844.png](https://i.postimg.cc/4yDb6wXP/Screenshot-2026-04-21-222844.png)](https://postimg.cc/dZ9yv2kZ)
   [![Screenshot-2026-04-21-223813.png](https://i.postimg.cc/d3bm2nJB/Screenshot-2026-04-21-223813.png)](https://postimg.cc/T5cDGVLL)

---

### Doctor Workflow

1. **Select a patient from queue** → opens the visit form.
2. **Presenting Complaints** — with durations, using terminology autocomplete.
3. **History** — past medical, surgical, social, menstrual — all with autocomplete.
4. **Examination** — general, cardiovascular, respiratory, abdominal, neurological, dermatological.
5. **Investigations** — name + result (e.g., `FBS: 6.2 mmol/L`).
6. **Blood Pressure** — one or more readings.
7. **Allergies** — persists across all visits.
8. **Diagnoses** — differential and working diagnosis.
9. **Drugs** — search → defaults auto-fill → adjust if needed. Full audit log of changes.
10. **Management Instructions** — free-text plus instruction bundles.
11. **End Visit** — marks patient visited; moves to pharmacist queue.

    [![Screenshot-2026-04-21-223849.png](https://i.postimg.cc/ZnGF8jJL/Screenshot-2026-04-21-223849.png)](https://postimg.cc/YLxWk6G4)

    [![Screenshot-2026-04-21-223922.png](https://i.postimg.cc/prwYfkPf/Screenshot-2026-04-21-223922.png)](https://postimg.cc/rR9rc10s)

    [![Screenshot-2026-04-21-224008.png](https://i.postimg.cc/rs0NR72j/Screenshot-2026-04-21-224008.png)](https://postimg.cc/5QJCZ70Q)

    [![Screenshot-2026-04-21-224120.png](https://i.postimg.cc/ZnBxvXzc/Screenshot-2026-04-21-224120.png)](https://postimg.cc/Zvmd17RB)

    [![Screenshot-2026-04-21-224141.png](https://i.postimg.cc/C5Bsn9p4/Screenshot-2026-04-21-224141.png)](https://postimg.cc/vxyVpqB1)

    [![Screenshot-2026-04-21-224244.png](https://i.postimg.cc/fytfS1Q7/Screenshot-2026-04-21-224244.png)](https://postimg.cc/BP3KdY6t)

    [![Screenshot-2026-04-21-224323.png](https://i.postimg.cc/qqhx6WH8/Screenshot-2026-04-21-224323.png)](https://postimg.cc/LgS1rCXX)

    [![Screenshot-2026-04-21-224403.png](https://i.postimg.cc/gjXHL1bX/Screenshot-2026-04-21-224403.png)](https://postimg.cc/8fG6qK5N)

---

### Nurse Workflow

Read-access summary view. Nurses can:
- View the patient list for the day
- Open patient history (all past visits)
- View visit summaries (notes, drugs, BP, investigations)

The nurse view does not modify clinical data.

---

### Pharmacist Workflow

#### Dispensing

1. Queue shows patients with `visited` status
2. Click patient → view full prescription
3. For each drug: click `Dispense` → select stock item → enter quantity
4. Mark visit as `Dispensed` when complete

#### Stock Management

- **Add Stock**: drug name, initial quantity, expiry date, low-stock threshold
- **Restock**: add quantity to existing stock (logged)
- **Mark Out of Stock**: toggle manually
- **Alerts panel**: drugs expiring ≤30 days, below threshold, or out of stock

  [![Screenshot-2026-04-21-224434.png](https://i.postimg.cc/wMyQRnYt/Screenshot-2026-04-21-224434.png)](https://postimg.cc/64KvDj3w)

  [![Screenshot-2026-04-21-224508.png](https://i.postimg.cc/brD9S4fs/Screenshot-2026-04-21-224508.png)](https://postimg.cc/N2tHWJMc)

  

---

## Advanced: Custom Unit Templates

Unit Templates define clinic types. The 6 built-in templates (GMC, DC, GI, GP, ORTHO, OFFICE) are **system-protected** and cannot be deleted. You can add your own.

### Via Admin UI (recommended)

1. Go to **Admin → Unit Templates**
2. Click **Add Unit Template**
3. Enter a name (e.g., `Rehabilitation Hub`) and a code (e.g., `RH`) — the code is auto-uppercased
4. Save

The new template appears immediately in Unit Management when creating units.

### Via Seeder (for deployments / fresh install)

Add to `database/seeders/UnitTemplateSeeder.php`:

```php
UnitTemplate::firstOrCreate(['code' => 'RH'], [
    'name'      => 'Rehabilitation Hub',
    'code'      => 'RH',
    'is_system' => true,   // set true if you want it protected from UI deletion
]);
```

```bash
php artisan db:seed --class=UnitTemplateSeeder
```

---

## Advanced: Custom View Templates & Clinical Pages

View Templates define role-based views for a Unit Template. Each template has a `blade_path` that points to a Blade file.

### Via Admin UI (recommended)

1. Go to **Admin → View Templates**
2. Click **Add View Template** (or the `+ Add View` button on a specific unit template row)
3. Fill in:
   - **Unit Template** — which clinic type this view belongs to
   - **View Template Name** — e.g., `RH - Physio View`
   - **Code** — auto-generated slug (e.g., `rh-physio`)
   - **Blade Path** — dot-notation path (e.g., `clinical.rh.physio`) — auto-suggested from the name
4. Save

**What happens automatically:**
- The view template record is created in the database
- The blade file is created at `resources/views/clinical/rh/physio.blade.php`
- The blade file contains a **full Developer Starter Guide** (tabbed UI with 6 sections — see below)

After creating the view template:
- Go to **Admin → View Management** and create a Unit View linking a unit to the new template
- Assign the Unit View to a user
- The user can now log in and reach the new clinical page

### Via Seeder (for deployments)

```php
$rhTemplate = UnitTemplate::where('code', 'RH')->first();

ViewTemplate::firstOrCreate(['code' => 'rh-physio'], [
    'name'             => 'RH - Physio View',
    'code'             => 'rh-physio',
    'blade_path'       => 'clinical.rh.physio',
    'unit_template_id' => $rhTemplate->id,
    'is_system'        => false,
]);
```

### The Developer Starter Guide

When a clinical user visits a newly-created view, they see a **Developer Starter Guide** — a full-page tabbed interface embedded in the blade file itself. The guide includes:

| Tab | Contents |
|-----|----------|
| **Getting Started** | 4-step instructions, live context values, working live examples |
| **Starter Template** | Copy-paste ready blank clinical page with syntax highlighting |
| **Components** | Snippets for alerts, cards, tables, forms, modals — with live preview |
| **Search Boxes** | Live terminology and drug autocomplete demos with copyable code |
| **Variables** | All PHP variables available in the view, with live rendered values |
| **Backend** | How to add routes and a controller for this page |

All code blocks have **copy-to-clipboard** buttons.

To replace the guide with a real page, open the blade file in your editor and replace its content. The file path is shown prominently in the guide banner.

### Variables available in every clinical view

`ClinicalDashboardController::show()` injects these into every view:

```php
$unitView       // UnitView model — the specific view instance the user selected
$unit           // Unit model — has ->name, ->institution, ->unitTemplate
$viewTemplate   // ViewTemplate model — has ->name, ->code, ->blade_path
$pageTitle      // String: "View Name — Unit Name"
auth()->user()  // The currently authenticated User model
```

### Minimal blade file skeleton

```blade
@extends('layouts.clinical')
@section('title', $pageTitle)

@push('styles')
<style>
    /* page-specific CSS */
</style>
@endpush

@section('content')

<div class="mb-4 d-flex align-items-start justify-content-between">
    <div>
        <h4 class="fw-bold mb-1">{{ $pageTitle }}</h4>
        <p class="text-muted small mb-0">
            {{ $unit->name }} &middot; {{ $unit->institution->name ?? '' }}
        </p>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <!-- your clinical content -->
    </div>
</div>

@endsection

@push('scripts')
<script>
    // page-specific JS
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
</script>
@endpush
```

### Adding backend routes for a clinical page

Place new routes **before** the `/{unitView}` catch-all at the bottom of the clinical group in `routes/web.php`:

```php
use App\Http\Controllers\Clinical\MyPageController;

Route::get('/{unitView}/my-page',  [MyPageController::class, 'index'])->name('clinical.my-page');
Route::post('/{unitView}/my-page', [MyPageController::class, 'store'])->name('clinical.my-page.store');
```

```bash
php artisan make:controller Clinical/MyPageController
```

Controller boilerplate:

```php
namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Models\UnitView;
use Illuminate\Http\Request;

class MyPageController extends Controller
{
    public function index(UnitView $unitView)
    {
        $unit         = $unitView->unit->load('institution', 'unitTemplate');
        $viewTemplate = $unitView->viewTemplate;
        $pageTitle    = $viewTemplate->name . ' — ' . $unit->name;
        $items        = MyModel::where('unit_id', $unit->id)->latest()->get();

        return view('clinical.my.page', compact('unitView', 'unit', 'viewTemplate', 'pageTitle', 'items'));
    }

    public function store(Request $request, UnitView $unitView)
    {
        $data = $request->validate(['notes' => 'required|string']);
        MyModel::create($data + ['unit_id' => $unitView->unit_id]);
        return back()->with('success', 'Saved.');
    }
}
```

---

## Advanced: Custom Terminology Boxes

Terminology **boxes** are named categories of terms. You can add unlimited custom boxes alongside the 19 built-in system boxes.

### Via Admin UI (recommended)

1. Go to **Admin → Terminology**
2. Click **Add Custom Box** (top-right)
3. Enter:
   - **Box Name** — displayed as the section heading (e.g., `Orthopaedic Findings`)
   - **Slug** — auto-generated from the name (e.g., `orthopaedic_findings`); this is the value you use as `data-category` in HTML
   - **Description** — optional note about what the box is for
4. Save

The new box appears at the bottom of the terminology management page. Add terms to it immediately.

### Deleting a custom box

A custom box can only be deleted when it has no terms. Delete all terms first, then use the trash icon in the box header.

System boxes (the original 19) are protected and cannot be deleted.

### Using the slug in a clinical page

Once you have a custom box with slug `orthopaedic_findings`, add this HTML to any clinical blade file:

```html
<input type="text"
       class="form-control terminology-search"
       data-category="orthopaedic_findings"
       name="ortho_findings"
       placeholder="Type a finding...">
```

The autocomplete is wired up automatically — no JavaScript needed.

The **Implementation Guide** button at the top-right of the Terminology Management page shows all slugs with copy buttons and ready-to-paste code examples.

### Via Seeder (for deployments)

```php
use App\Models\TerminologyCategory;
use App\Models\TerminologyTerm;

TerminologyCategory::firstOrCreate(['slug' => 'orthopaedic_findings'], [
    'name'        => 'Orthopaedic Findings',
    'slug'        => 'orthopaedic_findings',
    'description' => 'Musculoskeletal examination findings',
    'is_system'   => false,
    'sort_order'  => 100,
]);

$terms = ['Normal range of motion', 'Limited flexion', 'Joint effusion', 'Crepitus'];
foreach ($terms as $term) {
    TerminologyTerm::firstOrCreate([
        'category' => 'orthopaedic_findings',
        'term'     => $term,
    ]);
}
```

---

## Advanced: Using Terminology in Blade Views

### Simple autocomplete input

```html
<!-- Search across all terms in a category -->
<input type="text"
       class="form-control terminology-search"
       data-category="presenting_complaints"
       name="complaint"
       placeholder="Start typing...">
```

The `terminology-search` class is wired globally by the clinical layout. Multiple inputs on the same page all work independently.

### AJAX call from JavaScript

```javascript
fetch(`/terminology/search?category=presenting_complaints&q=${encodeURIComponent(query)}`)
    .then(r => r.json())
    .then(terms => {
        // terms = ["Headache", "Chest pain", "Fever", ...]
    });
```

### Search endpoint reference

```
GET /terminology/search?category={slug}&q={query}

Auth:     Any authenticated user (admin or clinical)
Params:   category — required, must be a valid slug
          q        — optional search string (partial match)
Response: JSON array of strings e.g. ["Headache", "Chest pain"]
```

### Tag-input pattern (multiple selections)

This is the pattern used in the GMC Doctor view for multi-select terminology fields:

```html
<div class="position-relative">
    <input type="text"
           class="form-control terminology-ac"
           data-category="presenting_complaints"
           placeholder="Type to search..."
           autocomplete="off">
    <ul class="list-group position-absolute w-100 shadow-sm"
        id="complaints-suggestions"
        style="display:none; max-height:200px; overflow-y:auto; z-index:10;"></ul>
</div>
<div id="complaints-tags" class="d-flex flex-wrap gap-1 mt-2"></div>
<input type="hidden" name="presenting_complaints" id="complaints-hidden" value="[]">
```

```javascript
document.querySelectorAll('.terminology-ac').forEach(input => {
    const category    = input.dataset.category;
    const suggestBox  = document.getElementById(category + '-suggestions');
    const tagsBox     = document.getElementById(category + '-tags');
    const hiddenField = document.getElementById(category + '-hidden');
    let selected      = JSON.parse(hiddenField.value || '[]');

    function renderTags() {
        tagsBox.innerHTML = selected.map((t, i) =>
            `<span class="badge bg-primary d-flex align-items-center gap-1">
                ${t}
                <button type="button" class="btn-close btn-close-white btn-sm"
                        data-index="${i}" style="font-size:.6rem;"></button>
            </span>`
        ).join('');
        hiddenField.value = JSON.stringify(selected);
        tagsBox.querySelectorAll('.btn-close').forEach(btn => {
            btn.addEventListener('click', () => {
                selected.splice(parseInt(btn.dataset.index), 1);
                renderTags();
            });
        });
    }

    let timer;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        const q = this.value.trim();
        if (!q) { suggestBox.style.display = 'none'; return; }

        timer = setTimeout(() => {
            fetch(`/terminology/search?category=${category}&q=${encodeURIComponent(q)}`)
                .then(r => r.json())
                .then(terms => {
                    suggestBox.innerHTML = terms
                        .filter(t => !selected.includes(t))
                        .map(t => `<li class="list-group-item list-group-item-action py-1 px-2"
                                       style="cursor:pointer">${t}</li>`)
                        .join('') || '<li class="list-group-item py-1 px-2 text-muted">No results</li>';
                    suggestBox.style.display = 'block';
                    suggestBox.querySelectorAll('li:not(.text-muted)').forEach(li => {
                        li.addEventListener('click', () => {
                            selected.push(li.textContent.trim());
                            renderTags();
                            input.value = '';
                            suggestBox.style.display = 'none';
                        });
                    });
                });
        }, 200);
    });

    document.addEventListener('click', e => {
        if (!input.contains(e.target) && !suggestBox.contains(e.target))
            suggestBox.style.display = 'none';
    });

    renderTags();
});
```

### Saving multi-select terminology in a controller

The hidden input submits a JSON string. Cast the field to `array` in the model:

```php
// app/Models/VisitNote.php
protected $casts = [
    'presenting_complaints' => 'array',
    // add your custom field here:
    'orthopaedic_findings'  => 'array',
];
```

```php
// In your controller store() / update():
$visit->note()->updateOrCreate(
    ['visit_id' => $visit->id],
    ['orthopaedic_findings' => $request->input('orthopaedic_findings', [])]
);
```

```blade
{{-- Reading in blade --}}
@foreach($visit->note->orthopaedic_findings ?? [] as $finding)
    <span class="badge bg-light text-dark border">{{ $finding }}</span>
@endforeach
```

### Adding a new JSON column to visit_notes

```bash
php artisan make:migration add_orthopaedic_findings_to_visit_notes_table
```

```php
// In the migration up():
$table->json('orthopaedic_findings')->nullable()->after('dermatological_findings');
```

```bash
php artisan migrate
```

Then add `'orthopaedic_findings'` to `$fillable` and `$casts` in `app/Models/VisitNote.php`.

---

## Database Schema

The file `database.sql` contains the complete schema, system seed data (unit/view/terminology templates), and demo patient data.

### Quick import

```bash
mysql -u root -p -e "CREATE DATABASE phims CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p phims < database.sql
php artisan db:seed --class=AdminSeeder
```

### Core table relationships

```
institutions (id, name, parent_id, code, email, phone, address)
    └── units (id, name, unit_number, institution_id, unit_template_id)
            └── unit_views (id, name, unit_id, view_template_id)
                    └── [pivot] user_views (user_id, unit_view_id)

unit_templates (id, name, code, is_system)
    └── view_templates (id, name, code, blade_path, unit_template_id, is_system)

users (id, name, email, role, institution_id, ...)
    ├── [pivot] user_units (user_id, unit_id)
    └── [pivot] user_views (user_id, unit_view_id)

terminology_categories (id, name, slug, description, code_system, is_system, sort_order)
    └── terminology_terms (id, category [→slug], term)

patients (id, name, dob, nic, mobile, phn, address)
    ├── patient_allergies (id, patient_id, allergen)
    └── clinic_visits (id, patient_id, unit_id, visit_date, category, status, ...)
            ├── visit_notes (id, visit_id, presenting_complaints JSON, ...)
            ├── blood_pressure_readings (id, visit_id, systolic, diastolic)
            ├── investigations (id, visit_id, name, value)
            ├── visit_drugs (id, visit_id, type, name, dose, frequency, duration)
            │       └── prescription_dispensings (id, visit_drug_id, stock_id, qty)
            └── visit_drug_changes (id, visit_id, action, old_values, new_values)

drug_names (id, name)
    └── drug_name_defaults (id, drug_name_id, type, dose, unit, frequency, duration)

pharmacy_stock (id, unit_view_id, drug_name, remaining, expiry_date, threshold)
    └── pharmacy_restock_logs (id, stock_id, action, amount, performed_by)

surgery_cases (id, patient_id, unit_id, arthroplasty_type, reg_no, surgery_done, ...)

── Interoperability ──────────────────────────────────────────────────────────

concept_mappings (id, mappable_type, mappable_id, system, code, display, is_primary)
    ↑ polymorphic — one row = one FHIR Coding.
      Shared by drug_names and terminology_terms; a concept may hold several codings.

rxnorm_concepts (rxcui, name, tty)
    ↑ local mirror of the RxNorm dictionary — `php artisan rxnorm:sync`

api_keys (id, name, key_prefix, key_hash, scopes, institution_id,
          last_used_at, expires_at, revoked_at, created_by)
    ↑ only the SHA-256 hash is stored; the plaintext is shown once
```

### Why one mapping table, not a column per system

`concept_mappings` is **polymorphic**, so `drug_names` and `terminology_terms` share it —
and so a concept can carry codings from several systems at once, which is the entire point
of a mapping table. Future coded entities (allergies, procedures) reuse it without a schema
change.

The `HasConceptMappings` trait (`app/Models/Concerns/`) provides `addMapping()`, `isCoded()`
and `toCodeableConcept()`, which emits a valid **FHIR CodeableConcept**. System URIs live in
`config/terminology.php`, not at the export site.

### Interoperability code layout

| Path | Purpose |
|------|---------|
| `config/fhir.php` | **Single source of truth** for the API surface — the CapabilityStatement, the admin endpoint reference and the scope picker are all generated from it, so they cannot drift |
| `config/terminology.php` | Code systems, their FHIR URIs, and which box binds to which |
| `routes/fhir.php` | The `/fhir` routes — stateless, no session, no CSRF |
| `app/Support/Fhir/Mapper.php` | Records → FHIR resources |
| `app/Support/Fhir/TerminologyCoder.php` | Free text → coded `CodeableConcept` |
| `app/Http/Middleware/AuthenticateApiKey.php` | Key + scope enforcement |

### is_system flag

`unit_templates`, `view_templates`, and `terminology_categories` all have an `is_system` boolean column.

| `is_system` | Meaning |
|-------------|---------|
| `true` | Seeded by the system; protected from deletion in the admin UI |
| `false` | Created via the admin UI; can be deleted when no longer in use |

### Visit categories

| Value | Description |
|-------|-------------|
| `opd` | General OPD visit |
| `new_clinic_visit` | First clinic attendance |
| `recurrent_clinic_visit` | Follow-up clinic visit |
| `urgent` | Urgent / priority case |

### Visit statuses

| Value | Meaning |
|-------|---------|
| `waiting` | In queue, not yet seen |
| `in_progress` | Currently with doctor |
| `visited` | Doctor done, awaiting pharmacy |
| `dispensed` | Pharmacy dispensed |
| `cancelled` | Removed from queue |

---

## Testing

```bash
# One-time: create the test database
mysql -u root -p -e "CREATE DATABASE phims_test;"

php artisan test
```

> **Tests run against `phims_test`, not `phims`.** `RefreshDatabase` drops every table it
> touches — without the separate database configured in `phpunit.xml`, running the suite
> would destroy your development data.

The suite covers standards coding (`tests/Feature/ConceptMappingTest.php`) and the FHIR API
(`tests/Feature/FhirApiTest.php`), including that keys are hashed and never stored, that a
key without the right scope is refused, that codings survive onto FHIR resources, and that an
unmapped concept returns `text` with no fabricated `coding`.

---

## License

OpenHIMS2 is open-source software licensed under the [MIT License](LICENSE).

---

## Contributing

Pull requests are welcome. For major changes, please open an issue first to discuss what you would like to change.

When contributing a new clinical view template:
1. Use Admin → View Templates to create it (blade file is auto-scaffolded)
2. Replace the developer guide content in the blade file with your clinical page
3. Optionally add it to `ViewTemplateSeeder.php` for reproducible deployments
4. Update this README with the new template details

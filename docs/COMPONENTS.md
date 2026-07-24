# Reusable Components

A **component** is a clinical block a view calls instead of reimplementing. The blood
pressure recorder, the investigation chart, the drug tables and the terminology tag
input each exist once, in one file, and every view that needs one calls it by tag.

```blade
<x-ohims.blood-pressure :visit="$visit" :unit-view="$unitView" :prev-visits="$prevVisits" />
```

Browse them at **`/admin/components`**. Each card opens onto what the component does,
the props it takes, what it depends on, and — read out of the blades themselves — every
place it is already used.

---

## Why this exists

Before this, the same blood-pressure table was written out in the doctor's visit page and
again in the patient profile, the same tag input was copy-pasted eleven times with only the
category changed, and a module that wanted a drug chart had no option but a twelfth copy.
Copies drift. A fix applied to one is a fix missing from the others, and nothing in the code
says which copies exist.

A component moves that to one place, and the usage table makes the blast radius of a change
visible before you make it.

---

## The six core components

| Short code | Tag | What it is |
|---|---|---|
| `PT-REG` | `<x-ohims.patient-registration />` | **Personal details only**: name, PHN, gender, DOB/age with the under-16 guardian branch, contact identity, address, NIC/mobile duplicate check |
| `BP-VITAL` | `<x-ohims.blood-pressure />` | BP capture + Chart/Table toggle over this visit's and previous visits' readings |
| `INV-LAB` | `<x-ohims.investigations />` | Investigation results grouped by test, each with its own chart/table |
| `DRG-CLINIC` | `<x-ohims.clinic-drugs />` | Standing clinic drug chart, change list, visit summary accordion |
| `DRG-MGMT` | `<x-ohims.management-drugs />` | This visit's prescription, with pharmacy availability from the GP module |
| `TERM-BOX` | `<x-ohims.terminology-input />` | Tag input bound to one terminology category, auto-saving into a visit-note field |

They form a dependency graph, enforced by the catalogue and shown on each detail page:

```
PT-REG ──┬── BP-VITAL
         ├── INV-LAB
         ├── TERM-BOX
         └── DRG-CLINIC ── DRG-MGMT
```

Everything depends on `PT-REG` because everything records against a patient. `DRG-MGMT`
additionally depends on `DRG-CLINIC`, which owns the allergy modal and duration helpers
they share, and supplies the standing chart its *Load Clinic Drugs* button copies from.

---

## Where the component ends: `PT-REG` and the slot

`PT-REG` answers **who the patient is** — the same question in every unit, which is what
makes it shared. It does *not* answer why they are here today. Visit category, OPD number
and admission vitals describe an **attendance**, and every unit template means something
different by that: a pharmacy has no visit category, a surgical register has no OPD number,
an office unit has neither. Baking the GMC's answer into the component would make every
other module fight it.

So those fields stay with the caller and are passed into the slot, where they render as a
second column inside the same `<form>`:

```blade
<x-ohims.patient-registration :unit-view="$unitView" submit-label="Register & Add to Queue">
    <span class="section-label">Visit Category</span>
    ... this unit's own attendance fields ...
</x-ohims.patient-registration>
```

With no slot the personal details run full width — which is what the edit page wants, since
correcting a spelling is not a new attendance.

The same line applies to any component you write: **shared is what is the same everywhere;
everything a unit template would answer differently belongs to the unit.** When you find
yourself adding a `showX` flag to switch off a block for one caller, that block wants to be
a slot.

### The standalone registration page

Because registering someone and admitting them are different acts, there is a page that
does only the first:

```
GET  /clinical/{unitView}/patients/new     clinical.patients.new
POST /clinical/{unitView}/patients         clinical.patients.register
```

It is PT-REG and nothing else — no visit category, no OPD number, no admission vitals, and
**no visit or queue entry is created**. Link to it from any module:

```blade
<a href="{{ route('clinical.patients.new', $unitView->id) }}">Register a patient</a>

{{-- ...or come straight back afterwards --}}
<a href="{{ route('clinical.patients.new', [$unitView->id, 'return' => '/' . request()->path()]) }}">
    Register a patient
</a>
```

`return` accepts a **site-relative path only**. An absolute URL, a protocol-relative one
(`//host`), a `javascript:` scheme or a missing leading slash are all refused and the user
goes to the unit dashboard instead — otherwise the parameter would turn the page into an
open redirect wearing the hospital's domain.

On success the redirect flashes `registered_patient_id`, so a caller can pick the new
patient up without searching for them:

```php
$id = session('registered_patient_id');
```

The record is scoped to the calling view: `institution_id`, `registered_unit_id`,
`registered_by` and `registered_at` are stamped at creation and **never rewritten by a later
edit** — correcting a spelling from another unit does not move where the patient was
registered. There is still exactly one `patients` table, so a patient registered by the
pharmacy is the same patient the clinic sees.

---

## FHIR compatibility

`patients` is laid out element by element against **FHIR R4 Patient**, and coded columns
store the code the standard publishes — so `Mapper::patient()` reads columns out rather than
translating, and `GET /fhir/Patient/{id}` returns what was typed.

| Form field | Column | FHIR element |
|---|---|---|
| Full Name | `name` | `Patient.name[0].text` |
| Family / Given Name | `family_name`, `given_name` | `Patient.name[0].family` / `.given[]` |
| Gender | `gender` | `Patient.gender` — required binding to `administrative-gender`, incl. `unknown` |
| Date of Birth | `dob` | `Patient.birthDate` |
| PHN / NIC / Passport | `phn`, `nic`, `passport_no` | `Patient.identifier[]` (usual / official / secondary) |
| Mobile / Home Phone / Email | `mobile`, `phone_home`, `email` | `Patient.telecom[]` (ContactPoint) |
| Address + City / District / Postal / Country | `address`, `address_*` | `Patient.address[0]` — free text becomes `.text`, parts fill `.city` `.district` `.postalCode` `.country` |
| Marital Status | `marital_status` | `Patient.maritalStatus` — HL7 v3 MaritalStatus |
| Preferred Language | `preferred_language` | `Patient.communication[0].language` — BCP-47 |
| Guardian name / relationship / mobile | `guardian_*` | `Patient.contact[0]` — relationship coded from HL7 v3 RoleCode |
| — | `deceased_date` | `Patient.deceasedDateTime`, and flips `Patient.active` to false |
| — | `institution_id` | `Patient.managingOrganization` |

**`config/patients.php` is the one place those value sets live.** The `<option>` list in the
form and the `coding` the mapper emits are read from the same array, so an option and the
code it exports cannot drift apart. Adding a marital status is one line there; the form and
the FHIR output both pick it up.

Two rules the mapper keeps:

- **Never invent a code.** A relationship with no recorded code emits `text: "Guardian"`
  with no `coding`; an unrecognised marital status emits nothing at all. Valid FHIR, and
  honest about what is known.
- **Never emit an empty element.** An address that has only the defaulted country is not an
  address anybody supplied, so it is omitted — a receiving system cannot tell "we don't
  know" from "it is blank" if you send the blank.

Fields are optional by design. Only name, gender and address are required; the rest are in a
collapsed *Additional details* disclosure so a busy OPD desk is not slowed by fields it will
leave empty, and an uncoded patient is a valid patient.

---

## Using a component in your module

### 1. Call the tag

Components live in the app, not in your package, so there is nothing to install. In any
blade under `modules/<CODE>/resources/views/`:

```blade
<x-ohims.blood-pressure
    :visit="$visit"
    :unit-view="$unitView"
    :prev-visits="$prevVisits" />
```

Prop names are kebab-case at the call site (`:unit-view`) and camelCase inside
(`$unitView`). A `:` prefix means the value is a PHP expression; without it the value is
a literal string.

Read the exact prop list on the component's page at `/admin/components/{CODE}` — that
table is generated from `config/components.php`, so it cannot fall out of date with what
the component accepts.

### 2. Give terminology inputs a unique short code

`TERM-BOX` is the one component where each call site is its own registered entry, because
one view holds many boxes and they are not interchangeable:

```blade
<x-ohims.terminology-input
    code="TERM-ORTHO-IMPLANT"
    label="Implant Type"
    category="ortho_implants"
    field="implant_type"
    :initial="$case->implant_type ?? []"
    :save-url="route('clinical.ortho.case.save', [$unitView->id, $case->id])"
    :storage-key="'case' . $case->id" />
```

- `code` must be unique across the whole app — prefix it with your module code.
- `category` is a `terminology_categories.slug`. Seed the box from your manifest's
  `terminology` key first; a category that does not exist yields an empty type-ahead and
  the usage table flags it in red.
- `field` is the column the tags are saved into.
- `storage-key` namespaces the localStorage draft. Include the record id or two records
  open in two tabs will overwrite each other's drafts.

For a two-part tag ("Fever x 5 days"), add `pair-with`, `connector` (what the clinician
reads between the inputs) and `join` (the word stored in the tag).

### 3. Re-scan

```bash
php artisan components:sync
```

or press **Rescan blades** on `/admin/components`. The module installer runs this for you
on install, enable, disable and uninstall.

---

## Shipping a component from a module

Declare it in your `module.json` under a `components` key, using the same shape as an
entry in `config/components.php`:

```json
"components": [
    {
        "code": "ORTHO-IMPLANT",
        "slug": "implant-picker",
        "name": "Implant Picker",
        "description": "Prosthesis selection with size and side, validated against the register.",
        "group": "prescribing",
        "icon": "bi-nut",
        "accent": "#d97706",
        "version": "1.0.0",
        "requires": ["PT-REG"],
        "capabilities": ["surgical_register"],
        "routes": ["clinical.ortho.case.save"],
        "props": [
            { "name": "case", "type": "SurgeryCase", "required": true, "description": "The case the implant is recorded on." }
        ]
    }
]
```

The blade goes at `modules/<CODE>/components/implant-picker.blade.php` — outside
`resources/views/`, so the `views` copy does not also sweep it into
`clinical/<code>/`. Add a `copies` entry for it; the tag `<x-ohims.implant-picker />`
resolves by path, so it has to land in `resources/views/components/ohims/`:

```json
"copies": {
    "components": "resources/views/components/ohims"
}
```

The installer registers the catalogue row and the uninstaller removes it, taking its usage
rows with it. A component owned by a **disabled** module renders nothing, exactly like a
component an admin has switched off.

---

## How the catalogue and usage table work

**`components`** is a cache of declarations, not a source of truth. `components:sync`
rebuilds it from `config/components.php` plus every installed module manifest. The only
column an admin owns is `status`, and sync preserves it — re-syncing never silently
re-enables something that was deliberately switched off.

**`component_usages`** is derived. The scanner reads the blades, finds `<x-ohims.* />`
tags, and rewrites the table wholesale. Editing a row by hand is pointless. Blade comments
are stripped before matching, so a tag named in a comment is documentation, not a call site.

The scanner reads module views from the **package** (`modules/<CODE>/resources/views`), not
from the copies the installer drops into `resources/views/clinical/<code>/` — the package
is the source of truth and the copies are gitignored build artifacts.

Where a tag's attribute is a bound expression (`:label="$sec['label']"`), the usage table
shows the expression rather than a resolved value. That is honest — it says the box is
generated in a loop — but it makes for a poor entry. Prefer writing one tag per box.

---

## Disabling

Disabling a component makes every call site render nothing. The tags stay in the blades;
nothing is torn out, and enabling puts it all back. A component cannot be disabled while an
enabled component depends on it — the UI refuses and names the blocker.

This is a switch for deployments that genuinely do not want a block (a unit that does not
prescribe, a site that records no investigations), not a debugging tool.

---

## Files

```
config/components.php                        core declarations + scan roots + view names
app/Models/Component.php                     catalogue row
app/Models/ComponentUsage.php                derived call site
app/Services/Components/ComponentRegistry.php   declarations → components table
app/Services/Components/ComponentScanner.php    blades → component_usages table
app/Console/Commands/ComponentsSync.php      php artisan components:sync
app/Http/Controllers/Admin/ComponentController.php
resources/views/components/ohims/*.blade.php    the components themselves
resources/views/components/ohims/partials/      shared @once CSS and the allergy modal
resources/views/admin/components/               the admin cards and detail page
```

{{--
  DRG-MGMT — Management Drug List
  ────────────────────────────────────────────────────────────────────────────
  The short course prescribed at this visit, kept separate from the standing
  clinic chart. "Load Clinic Drugs" copies the standing chart across in one
  click and marks the copied rows, so a reviewer can still tell what was newly
  authored here.

  The availability column is answered by the GP pharmacy module over the module
  API and is fail-soft in both directions: with no pharmacy installed the
  column simply does not render, and a failing call leaves a blank cell.
  Prescribing must never depend on the pharmacy being there.

  Depends on DRG-CLINIC for the shared allergy modal and duration helpers.
--}}
@props([
    'visit',
    'unitView',
    'drugs',
    'clinicDrugs' => null,
    'note'        => null,
    'showStock'   => true,
    'readonly'    => null,
    'types'       => null,
    'units'       => null,
    'frequencies' => null,
])

@php
    $componentEnabled = app(\App\Services\Components\ComponentRegistry::class)->enabled('DRG-MGMT');

    /* Internal names match the markup this component was extracted from. */
    $managementDrugs = $drugs;
    $clinicDrugs     = $clinicDrugs ?? collect();
    $mgmtReadonly    = $readonly ?? ($visit->status === 'visited');
    $mgmtNote        = $note ?? $visit->note;

    $drugTypes = $types       ?? ['Oral','S/C','IM','IV','S/L','Syrup','MDI','DPI','Suppository','LA'];
    $drugUnits = $units       ?? ['mg','g','mcg','ml','tabs','item'];
    $drugFreqs = $frequencies ?? ['mane','nocte','bd','tds','daily','EOD','SOS'];

    /* Stock is asked of the GP module, never read from its table directly —
       a cross-boundary query would fatal the moment GP is uninstalled and its
       tables are dropped. One call per distinct drug name, resolved up front. */
    $stockLevels = [];

    if ($showStock) {
        foreach ($managementDrugs->pluck('name')->unique() as $drugName) {
            $answer = \App\Facades\ModuleApi::callSoft('gp', 'stock.availability', [
                'drug'           => $drugName,
                'institution_id' => $unitView->unit->institution_id,
            ]);

            if ($answer === null) {
                $stockLevels = [];   // pharmacy unavailable — drop the column entirely
                break;
            }

            $stockLevels[$drugName] = (bool) ($answer['in_stock'] ?? false);
        }
    }

    $showStockColumn = $showStock && $stockLevels !== [];
@endphp

@if($componentEnabled)
@include('components.ohims.partials._drug-shared')

<div class="ohims-management-drugs" data-component="DRG-MGMT" data-short-code="DRG-MGMT">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
            <span class="fw-semibold">
                <i class="bi bi-clipboard2-check me-1 text-primary"></i>Management
            </span>
            @if(! $mgmtReadonly && $clinicDrugs->isNotEmpty())
            <button type="button" id="load-clinic-drugs-btn" class="btn btn-sm btn-outline-info">
                <i class="bi bi-arrow-down-circle me-1"></i>Load Clinic Drugs
                <span class="badge bg-info text-white ms-1">{{ $clinicDrugs->count() }}</span>
            </button>
            @endif
        </div>
        <div class="card-body p-4">

            {{-- Management Drug Add Form --}}
            @unless($mgmtReadonly)
            <form id="mgmt-drug-add-form" class="row g-2 align-items-end mb-4">
                <div class="col-sm-3">
                    <label class="form-label form-label-sm mb-1">Drug Name</label>
                    <div class="drug-name-wrap">
                        <input type="text" name="name" id="mgmt_drug_name" class="form-control form-control-sm"
                               placeholder="Type to search…" autocomplete="off" required>
                        <span class="drug-ai-spinner" id="mgmt-drug-ai-spinner">
                            <span class="spinner-border spinner-border-sm"></span>
                        </span>
                        <div id="mgmt-drug-name-dropdown" class="tag-dropdown"></div>
                    </div>
                </div>
                <div class="col-sm-2">
                    <label class="form-label form-label-sm mb-1">Route</label>
                    <select name="type" id="mgmt_drug_type" class="form-select form-select-sm">
                        @foreach($drugTypes as $dt)
                            <option value="{{ $dt }}" @selected($dt === 'Oral')>{{ $dt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-1">
                    <label class="form-label form-label-sm mb-1">Dose</label>
                    <input type="text" name="dose" id="mgmt_drug_dose" class="form-control form-control-sm"
                           placeholder="e.g. 500" required maxlength="50">
                </div>
                <div class="col-sm-1">
                    <label class="form-label form-label-sm mb-1">Unit</label>
                    <select name="unit" id="mgmt_drug_unit" class="form-select form-select-sm">
                        @foreach($drugUnits as $du)
                            <option value="{{ $du }}">{{ $du }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-2">
                    <label class="form-label form-label-sm mb-1">Frequency</label>
                    <select name="frequency" id="mgmt_drug_frequency" class="form-select form-select-sm">
                        @foreach($drugFreqs as $df)
                            <option value="{{ $df }}">{{ $df }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-2">
                    <label class="form-label form-label-sm mb-1">Duration</label>
                    <div class="dur-group input-group input-group-sm" id="mgmt-drug-dur-group">
                        <input type="text" inputmode="numeric" class="form-control form-control-sm dur-qty" value="5" style="max-width:58px;">
                        <select class="form-select form-select-sm dur-unit">
                            <option value="days">days</option>
                            <option value="weeks">weeks</option>
                            <option value="months">months</option>
                        </select>
                        <input type="hidden" name="duration" value="5 days">
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Add
                    </button>
                </div>
            </form>
            @endunless

            {{-- Management Drugs Table --}}
            <div id="mgmt-drug-empty"
                 class="text-center py-4 text-muted border rounded {{ $managementDrugs->isNotEmpty() ? 'd-none' : '' }}">
                <i class="bi bi-capsule" style="font-size:2rem;opacity:.15;"></i>
                <p class="mt-2 small mb-0">No management drugs added yet</p>
            </div>
            <table id="mgmt-drug-table"
                   class="table table-sm table-bordered mb-0 {{ $managementDrugs->isEmpty() ? 'd-none' : '' }}">
                <thead class="table-light">
                    <tr>
                        <th style="width:8%">Type</th>
                        <th>Drug</th>
                        <th style="width:8%">Dose</th>
                        <th style="width:7%">Unit</th>
                        <th style="width:9%">Freq.</th>
                        <th style="width:9%">Duration</th>
                        @if($showStockColumn)<th style="width:11%">Availability</th>@endif
                        @unless($mgmtReadonly)<th style="width:7%"></th>@endunless
                    </tr>
                </thead>
                <tbody id="mgmt-drug-tbody">
                    @foreach($managementDrugs as $drug)
                    <tr id="mgmt-drug-row-{{ $drug->id }}">
                        <td class="mgmt-cell-type">{{ $drug->type }}</td>
                        <td class="mgmt-cell-name">{{ $drug->name }}</td>
                        <td class="mgmt-cell-dose">{{ $drug->dose }}</td>
                        <td class="mgmt-cell-unit">{{ $drug->unit }}</td>
                        <td class="mgmt-cell-freq">{{ $drug->frequency }}</td>
                        <td class="mgmt-cell-duration">{{ $drug->duration ?? '5 days' }}</td>
                        @if($showStockColumn)
                        <td class="mgmt-cell-avail">
                            @if($stockLevels[$drug->name] ?? false)
                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:.7rem;">
                                    <i class="bi bi-check-circle me-1"></i>Available
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:.7rem;">
                                    <i class="bi bi-x-circle me-1"></i>O/S
                                </span>
                            @endif
                        </td>
                        @endif
                        @unless($mgmtReadonly)
                        <td class="text-end text-nowrap">
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary py-0 px-1 mgmt-drug-edit-btn"
                                    data-id="{{ $drug->id }}"
                                    data-url="{{ route('clinical.doctor.drug.update', [$unitView->id, $drug->id]) }}">
                                <i class="bi bi-pencil" style="font-size:.7rem;"></i>
                            </button>
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger py-0 px-1 ms-1 mgmt-drug-del-btn"
                                    data-id="{{ $drug->id }}"
                                    data-url="{{ route('clinical.doctor.drug.delete', [$unitView->id, $drug->id]) }}">
                                <i class="bi bi-trash3" style="font-size:.7rem;"></i>
                            </button>
                        </td>
                        @endunless
                    </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Instruction — a terminology box like any other, so it is the
                 TERM-BOX component rather than a fourth copy of the tag input. --}}
            <div class="mt-4 pt-3 border-top">
                <x-ohims.terminology-input
                    code="TERM-MGMT-INSTR"
                    label="Instruction"
                    category="general_instructions"
                    field="management_instruction"
                    :initial="$mgmtNote?->management_instruction ?? []"
                    :save-url="route('clinical.doctor.save-notes', [$unitView->id, $visit->id])"
                    :storage-key="'v' . $visit->id"
                    placeholder="Type or select an instruction…"
                    section-class="instr-tag-section"
                    tags-class="instr-tags"
                    :disabled="$mgmtReadonly" />
            </div>

        </div>
    </div>
</div>

{{-- Edit Management Drug modal --}}
@unless($mgmtReadonly)
    <div class="modal fade" id="mgmtDrugEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit Management Drug</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="mgmt-drug-edit-form">
                        <input type="hidden" id="mgmt_edit_drug_id">
                        <input type="hidden" id="mgmt_edit_drug_url">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label form-label-sm">Drug Name</label>
                                <div class="drug-name-wrap">
                                    <input type="text" name="name" id="mgmt_edit_name" class="form-control form-control-sm"
                                           autocomplete="off" required>
                                    <span class="drug-ai-spinner" id="mgmt-edit-drug-ai-spinner">
                                        <span class="spinner-border spinner-border-sm"></span>
                                    </span>
                                    <div id="mgmt-edit-drug-name-dropdown" class="tag-dropdown"></div>
                                </div>
                            </div>
                            <div class="col-4">
                                <label class="form-label form-label-sm">Route</label>
                                <select name="type" id="mgmt_edit_type" class="form-select form-select-sm">
                                    @foreach($drugTypes as $dt)
                                        <option value="{{ $dt }}">{{ $dt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label form-label-sm">Dose</label>
                                <input type="text" name="dose" id="mgmt_edit_dose" class="form-control form-control-sm"
                                       required maxlength="50">
                            </div>
                            <div class="col-4">
                                <label class="form-label form-label-sm">Unit</label>
                                <select name="unit" id="mgmt_edit_unit" class="form-select form-select-sm">
                                    @foreach($drugUnits as $du)
                                        <option value="{{ $du }}">{{ $du }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label form-label-sm">Frequency</label>
                                <select name="frequency" id="mgmt_edit_frequency" class="form-select form-select-sm">
                                    @foreach($drugFreqs as $df)
                                        <option value="{{ $df }}">{{ $df }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label form-label-sm">Duration</label>
                                <div class="dur-group input-group input-group-sm" id="mgmt-edit-dur-group">
                                    <input type="text" inputmode="numeric" class="form-control form-control-sm dur-qty" value="5" style="max-width:58px;">
                                    <select class="form-select form-select-sm dur-unit">
                                        <option value="days">days</option>
                                        <option value="weeks">weeks</option>
                                        <option value="months">months</option>
                                    </select>
                                    <input type="hidden" name="duration" value="5 days">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-primary" id="mgmt-drug-edit-save-btn">
                        <i class="bi bi-check-lg me-1"></i>Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>
@endunless

@push('scripts')
<script>
(function () {
    'use strict';

    const CSRF              = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const STORE_URL         = "{{ route('clinical.doctor.drug.store', [$unitView->id, $visit->id]) }}";
    const STOCK_CHECK_URL   = "{{ route('clinical.doctor.drug-stock-check', $unitView->id) }}";
    const CLINIC_DRUGS      = {!! json_encode($clinicDrugs->map(fn($d) => ['type'=>$d->type,'name'=>$d->name,'dose'=>$d->dose,'unit'=>$d->unit,'frequency'=>$d->frequency,'duration'=>$d->duration??'30 days'])->values()) !!};
    const PATIENT_ALLERGIES = {!! json_encode($visit->patient->allergies->pluck('allergen')->map(fn($a) => mb_strtolower($a))->values()) !!};
    const DRUG_SEARCH_URL = "{{ route('drugs.search') }}";
    const AI_DEFAULTS_URL = "{{ route('drug.defaults') }}";
    const TERM_SEARCH_URL = "{{ route('terminology.search') }}";
    const SAVE_NOTES_URL  = "{{ route('clinical.doctor.save-notes', [$unitView->id, $visit->id]) }}";

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function debounce(fn, ms) {
        let t;
        return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
    }

    // ── AI defaults autofill ─────────────────────────────────────────────────
    function flashField(el) {
        el.classList.remove('ai-filled');
        void el.offsetWidth;
        el.classList.add('ai-filled');
    }

    async function applyAiDefaults(drugName, fields, spinner) {
        spinner.style.display = 'inline';
        try {
            const url  = `${AI_DEFAULTS_URL}?name=${encodeURIComponent(drugName)}`;
            const data = await fetch(url, { headers: { Accept: 'application/json' } }).then(r => r.json());
            if (data.error) return;
            if (data.type      && fields.type)          { fields.type.value      = data.type;      flashField(fields.type); }
            if (data.dose      && fields.dose)          { fields.dose.value      = data.dose;      flashField(fields.dose); }
            if (data.unit      && fields.unit)          { fields.unit.value      = data.unit;      flashField(fields.unit); }
            if (data.frequency && fields.frequency)     { fields.frequency.value = data.frequency; flashField(fields.frequency); }
            if (data.duration  && fields.durationGroup) { setDurationGroup(fields.durationGroup, data.duration); flashField(fields.durationGroup.querySelector('.dur-qty')); }
        } catch (_) {} finally {
            spinner.style.display = 'none';
        }
    }

    // ── Drug name autocomplete ────────────────────────────────────────────────
    function wireNameAutocomplete(input, dropdown, spinner, fields) {
        let timer;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            const q = this.value.trim();
            if (q.length < 1) { dropdown.style.display = 'none'; dropdown.innerHTML = ''; return; }
            timer = setTimeout(async () => {
                try {
                    const items = await fetch(`${DRUG_SEARCH_URL}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } }).then(r => r.json());
                    if (!items.length) { dropdown.style.display = 'none'; return; }
                    dropdown.innerHTML = items.map(t => `<div class="dd-item" data-val="${escHtml(t)}">${escHtml(t)}</div>`).join('');
                    dropdown.style.display = 'block';
                } catch (_) { dropdown.style.display = 'none'; }
            }, 250);
        });
        dropdown.addEventListener('mousedown', function (e) {
            const item = e.target.closest('.dd-item');
            if (!item) return;
            e.preventDefault();
            input.value = item.dataset.val;
            dropdown.style.display = 'none';
            applyAiDefaults(item.dataset.val, fields, spinner);
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('#' + input.id) && !dropdown.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    }

    // ── Add form ─────────────────────────────────────────────────────────────
    const addForm = document.getElementById('mgmt-drug-add-form');
    const addNameInput  = document.getElementById('mgmt_drug_name');
    const addNameDd     = document.getElementById('mgmt-drug-name-dropdown');
    const addSpinner    = document.getElementById('mgmt-drug-ai-spinner');

    wireDurationGroup(document.getElementById('mgmt-drug-dur-group'));
    wireDurationGroup(document.getElementById('mgmt-edit-dur-group'));

    if (addNameInput) {
        wireNameAutocomplete(addNameInput, addNameDd, addSpinner, {
            type:          document.getElementById('mgmt_drug_type'),
            dose:          document.getElementById('mgmt_drug_dose'),
            unit:          document.getElementById('mgmt_drug_unit'),
            frequency:     document.getElementById('mgmt_drug_frequency'),
            durationGroup: document.getElementById('mgmt-drug-dur-group'),
        });
    }

    const mgmtTbody  = document.getElementById('mgmt-drug-tbody');
    const mgmtTable  = document.getElementById('mgmt-drug-table');
    const mgmtEmpty  = document.getElementById('mgmt-drug-empty');

    // ── Helpers ───────────────────────────────────────────────────────────────
    function availBadge(inStock) {
        return inStock
            ? `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:.7rem;"><i class="bi bi-check-circle me-1"></i>Available</span>`
            : `<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:.7rem;"><i class="bi bi-x-circle me-1"></i>O/S</span>`;
    }

    async function checkStock(drugName) {
        try {
            const r = await fetch(STOCK_CHECK_URL + '?drug=' + encodeURIComponent(drugName), {
                headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
            });
            return await r.json();  // { in_stock, remaining }
        } catch { return { in_stock: false, remaining: 0 }; }
    }

    function isAllergic(drugName) {
        const lower = drugName.toLowerCase();
        return PATIENT_ALLERGIES.some(a => lower.includes(a) || a.includes(lower));
    }

    function buildMgmtActionCell(id, updateUrl, deleteUrl) {
        return `<td class="text-end text-nowrap">
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1 mgmt-drug-edit-btn"
                    data-id="${id}" data-url="${escHtml(updateUrl)}">
                <i class="bi bi-pencil" style="font-size:.7rem;"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 ms-1 mgmt-drug-del-btn"
                    data-id="${id}" data-url="${escHtml(deleteUrl)}">
                <i class="bi bi-trash3" style="font-size:.7rem;"></i>
            </button>
        </td>`;
    }

    async function doAddMgmtDrug(body) {
        const res  = await fetch(STORE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
            body: JSON.stringify(body),
        });
        const data = await res.json();
        if (!data.ok) return;

        const d   = data.drug;
        const dur = d.duration || '';
        const drugUrl = "{{ url('clinical/' . $unitView->id . '/drug') }}/" + d.id;
        const actionCell = buildMgmtActionCell(d.id, drugUrl, drugUrl);

        // Check stock for the availability cell
        const stock = await checkStock(d.name);

        const tr = document.createElement('tr');
        tr.id = 'mgmt-drug-row-' + d.id;
        tr.innerHTML = `
            <td class="mgmt-cell-type">${escHtml(d.type)}</td>
            <td class="mgmt-cell-name">${escHtml(d.name)}</td>
            <td class="mgmt-cell-dose">${escHtml(d.dose)}</td>
            <td class="mgmt-cell-unit">${escHtml(d.unit)}</td>
            <td class="mgmt-cell-freq">${escHtml(d.frequency)}</td>
            <td class="mgmt-cell-duration">${escHtml(dur)}</td>
            <td class="mgmt-cell-avail">${availBadge(stock.in_stock)}</td>
            ${actionCell}`;
        mgmtTbody.appendChild(tr);
        mgmtEmpty.classList.add('d-none');
        mgmtTable.classList.remove('d-none');
    }

    if (addForm) {
        addForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const body = Object.fromEntries(new FormData(addForm).entries());
            body.section = 'management';

            // Allergy check
            if (PATIENT_ALLERGIES.length && isAllergic(body.name)) {
                const allergyModal = new bootstrap.Modal(document.getElementById('allergyWarningModal'));
                document.getElementById('allergy-warning-drug-name').textContent = body.name;
                document.getElementById('allergy-warning-confirm').onclick = async function () {
                    allergyModal.hide();
                    try {
                        await doAddMgmtDrug(body);
                        addForm.reset();
                        document.getElementById('mgmt_drug_type').value = 'Oral';
                        setDurationGroup(document.getElementById('mgmt-drug-dur-group'), '5 days');
                    } catch (err) { console.error(err); }
                };
                allergyModal.show();
                return;
            }

            try {
                await doAddMgmtDrug(body);
                addForm.reset();
                document.getElementById('mgmt_drug_type').value = 'Oral';
                setDurationGroup(document.getElementById('mgmt-drug-dur-group'), '5 days');
            } catch (err) { console.error(err); }
        });
    }

    // ── Load Clinic Drugs ─────────────────────────────────────────────────────
    const loadClinicBtn = document.getElementById('load-clinic-drugs-btn');
    if (loadClinicBtn) {
        loadClinicBtn.addEventListener('click', async function () {
            const clinicDrugs = CLINIC_DRUGS;
            if (!clinicDrugs.length) return;

            // Collect names already in management table to avoid duplicates
            // Use firstChild text only so the "Clinic" badge span doesn't pollute the name
            const existingNames = new Set(
                [...mgmtTbody.querySelectorAll('.mgmt-cell-name')].map(el => {
                    const node = el.firstChild;
                    return (node ? node.textContent : el.textContent).trim().toLowerCase();
                })
            );

            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Loading…';

            let added = 0;
            for (const drug of clinicDrugs) {
                if (existingNames.has(drug.name.toLowerCase())) continue;
                try {
                    const res  = await fetch(STORE_URL, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                        body: JSON.stringify({ ...drug, section: 'management' }),
                    });
                    const data = await res.json();
                    if (!data.ok) continue;

                    const d      = data.drug;
                    const dur    = d.duration || '';
                    const drugUrl = "{{ url('clinical/' . $unitView->id . '/drug') }}/" + d.id;
                    const actionCell = buildMgmtActionCell(d.id, drugUrl, drugUrl);
                    const stock  = await checkStock(d.name);

                    const tr = document.createElement('tr');
                    tr.id = 'mgmt-drug-row-' + d.id;
                    tr.className = 'clinic-loaded-row';
                    tr.innerHTML = `
                        <td class="mgmt-cell-type">${escHtml(d.type)}</td>
                        <td class="mgmt-cell-name">${escHtml(d.name)}<span class="clinic-loaded-badge">Clinic</span></td>
                        <td class="mgmt-cell-dose">${escHtml(d.dose)}</td>
                        <td class="mgmt-cell-unit">${escHtml(d.unit)}</td>
                        <td class="mgmt-cell-freq">${escHtml(d.frequency)}</td>
                        <td class="mgmt-cell-duration">${escHtml(dur)}</td>
                        <td class="mgmt-cell-avail">${availBadge(stock.in_stock)}</td>
                        ${actionCell}`;
                    mgmtTbody.appendChild(tr);
                    existingNames.add(drug.name.toLowerCase());
                    added++;

                    mgmtEmpty.classList.add('d-none');
                    mgmtTable.classList.remove('d-none');
                } catch (err) { console.error(err); }
            }

            this.disabled = false;
            if (added === 0) {
                this.innerHTML = '<i class="bi bi-check-circle me-1"></i>Already loaded';
            } else {
                this.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Loaded';
                this.classList.replace('btn-outline-info', 'btn-info');
                this.classList.add('text-white');
            }
        });
    }

    // ── Edit (open modal) ─────────────────────────────────────────────────────
    if (mgmtTbody) {
        mgmtTbody.addEventListener('click', function (e) {
            const editBtn = e.target.closest('.mgmt-drug-edit-btn');
            if (!editBtn) return;
            const row = document.getElementById('mgmt-drug-row-' + editBtn.dataset.id);
            document.getElementById('mgmt_edit_drug_id').value   = editBtn.dataset.id;
            document.getElementById('mgmt_edit_drug_url').value  = editBtn.dataset.url;
            document.getElementById('mgmt_edit_type').value      = row.querySelector('.mgmt-cell-type').textContent.trim();
            const nameCell = row.querySelector('.mgmt-cell-name');
            document.getElementById('mgmt_edit_name').value = (nameCell.firstChild ? nameCell.firstChild.textContent : nameCell.textContent).trim();
            document.getElementById('mgmt_edit_dose').value      = row.querySelector('.mgmt-cell-dose').textContent.trim();
            document.getElementById('mgmt_edit_unit').value      = row.querySelector('.mgmt-cell-unit').textContent.trim();
            document.getElementById('mgmt_edit_frequency').value = row.querySelector('.mgmt-cell-freq').textContent.trim();
            setDurationGroup(document.getElementById('mgmt-edit-dur-group'), row.querySelector('.mgmt-cell-duration').textContent.trim());
            new bootstrap.Modal(document.getElementById('mgmtDrugEditModal')).show();
        });
    }

    // Edit modal — drug name autocomplete
    const editNameInput = document.getElementById('mgmt_edit_name');
    const editNameDd    = document.getElementById('mgmt-edit-drug-name-dropdown');
    const editSpinner   = document.getElementById('mgmt-edit-drug-ai-spinner');
    if (editNameInput) {
        wireNameAutocomplete(editNameInput, editNameDd, editSpinner, {
            type:          document.getElementById('mgmt_edit_type'),
            dose:          document.getElementById('mgmt_edit_dose'),
            unit:          document.getElementById('mgmt_edit_unit'),
            frequency:     document.getElementById('mgmt_edit_frequency'),
            durationGroup: document.getElementById('mgmt-edit-dur-group'),
        });
    }

    // ── Save edit ─────────────────────────────────────────────────────────────
    const saveEditBtn = document.getElementById('mgmt-drug-edit-save-btn');
    if (saveEditBtn) {
        saveEditBtn.addEventListener('click', async function () {
            const form = document.getElementById('mgmt-drug-edit-form');
            const url  = document.getElementById('mgmt_edit_drug_url').value;
            const id   = document.getElementById('mgmt_edit_drug_id').value;
            const body = Object.fromEntries(new FormData(form).entries());
            try {
                const res  = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        Accept: 'application/json',
                        'X-HTTP-Method-Override': 'PATCH',
                    },
                    body: JSON.stringify(body),
                });
                const data = await res.json();
                if (!data.ok) return;

                const d   = data.drug;
                const row = document.getElementById('mgmt-drug-row-' + id);
                if (row) {
                    row.querySelector('.mgmt-cell-type').textContent     = d.type;
                    row.querySelector('.mgmt-cell-name').textContent     = d.name;
                    row.querySelector('.mgmt-cell-dose').textContent     = d.dose;
                    row.querySelector('.mgmt-cell-unit').textContent     = d.unit;
                    row.querySelector('.mgmt-cell-freq').textContent     = d.frequency;
                    row.querySelector('.mgmt-cell-duration').textContent = d.duration || '';
                }
                bootstrap.Modal.getInstance(document.getElementById('mgmtDrugEditModal')).hide();
            } catch (err) { console.error(err); }
        });
    }

    // ── Delete ────────────────────────────────────────────────────────────────
    if (mgmtTbody) {
        mgmtTbody.addEventListener('click', async function (e) {
            const delBtn = e.target.closest('.mgmt-drug-del-btn');
            if (!delBtn) return;
            if (!confirm('Remove this drug from management?')) return;
            try {
                const res  = await fetch(delBtn.dataset.url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json', 'Content-Type': 'application/json' },
                });
                const data = await res.json();
                if (!data.ok) return;
                const row = document.getElementById('mgmt-drug-row-' + delBtn.dataset.id);
                if (row) row.remove();
                if (!mgmtTbody.querySelector('tr')) {
                    mgmtTable.classList.add('d-none');
                    mgmtEmpty.classList.remove('d-none');
                }
            } catch (err) { console.error(err); }
        });
    }

})();
</script>
@endpush
@endif

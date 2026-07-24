{{--
  DRG-CLINIC — Clinic Drug Chart
  ────────────────────────────────────────────────────────────────────────────
  Three tabs over the standing clinic prescription:

    Active Drugs   the chart itself, with inline add / edit / discontinue
    Change List    every add, edit and discontinue rendered as a sentence
    Visit Summary  a paginated accordion of completed clinic visits

  Drug names autocomplete against the RxNorm-coded drug list and pull their
  default route/dose/frequency from it. Prescribing a drug the patient is
  recorded as allergic to raises a confirm dialog rather than silently
  accepting it — the allergy modal comes from the shared partial.
--}}
@props([
    'visit',
    'unitView',
    'drugs',
    'changes'       => null,
    'summaryVisits' => null,
    'prevVisits'    => null,
    'readonly'      => null,
    'types'         => null,
    'units'         => null,
    'frequencies'   => null,
])

@php
    $componentEnabled = app(\App\Services\Components\ComponentRegistry::class)->enabled('DRG-CLINIC');

    /* Internal names match the markup this component was extracted from. */
    $clinicDrugs    = $drugs;
    $allDrugChanges = $changes ?? collect();
    $drugReadonly   = $readonly ?? ($visit->status === 'visited');

    $drugTypes = $types       ?? ['Oral','S/C','IM','IV','S/L','Syrup','MDI','DPI','Suppository','LA'];
    $drugUnits = $units       ?? ['mg','g','mcg','ml','tabs','item'];
    $drugFreqs = $frequencies ?? ['mane','nocte','bd','tds','daily','EOD','SOS'];

    /* Completed clinic visits, newest first, with the current one folded in
       once it has been ended — an in-progress visit is not yet a summary. */
    if ($summaryVisits === null) {
        $summaryVisits = ($prevVisits ?? collect())
            ->sortByDesc('visit_date')
            ->sortByDesc('visit_number')
            ->values();

        if ($visit->status === 'visited') {
            $summaryVisits = $summaryVisits->prepend($visit);
        }

        $summaryVisits = $summaryVisits
            ->filter(fn ($v) => in_array($v->category, ['new_clinic_visit', 'recurrent_clinic_visit']))
            ->values();
    }

    $catBadge = [
        'opd'                    => ['OPD',             'bg-primary-subtle text-primary border-primary-subtle'],
        'new_clinic_visit'       => ['New Clinic',      'bg-success-subtle text-success border-success-subtle'],
        'recurrent_clinic_visit' => ['Recurrent Visit', 'bg-info-subtle text-info border-info-subtle'],
        'urgent'                 => ['Urgent',          'bg-danger-subtle text-danger border-danger-subtle'],
    ];
@endphp

@if($componentEnabled)
@include('components.ohims.partials._drug-shared')

<div class="ohims-clinic-drugs" data-component="DRG-CLINIC" data-short-code="DRG-CLINIC">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom pb-0">
            <p class="fw-semibold mb-2" style="font-size:.875rem;">
                <i class="bi bi-hospital me-1 text-success"></i>Clinic Section
            </p>
            <ul class="nav nav-tabs card-header-tabs" id="drug-chart-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-semibold" id="drug-active-tab"
                            data-bs-toggle="tab" data-bs-target="#drug-active-pane" type="button" role="tab">
                        <i class="bi bi-capsule me-1 text-success"></i>Active Drugs
                        <span class="badge bg-success ms-1" id="drug-count-badge">{{ $clinicDrugs->count() }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold" id="drug-changes-tab"
                            data-bs-toggle="tab" data-bs-target="#drug-changes-pane" type="button" role="tab">
                        <i class="bi bi-clock-history me-1 text-muted"></i>Change List
                        <span class="badge bg-secondary ms-1" id="change-count-badge">{{ $allDrugChanges->count() }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold" id="visit-summary-tab"
                            data-bs-toggle="tab" data-bs-target="#visit-summary-pane" type="button" role="tab">
                        <i class="bi bi-journal-medical me-1 text-primary"></i>Clinic Visit Summary
                        <span class="badge bg-primary ms-1">{{ $summaryVisits->count() }}</span>
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-4 tab-content" id="drug-chart-tab-content">

            {{-- ── Tab 1: Active Drugs ─────────────────────────────────── --}}
            <div class="tab-pane fade show active" id="drug-active-pane" role="tabpanel">

                {{-- Add form --}}
                @unless($drugReadonly)
                <form id="drug-add-form" class="row g-2 align-items-end mb-4">
                    <div class="col-sm-3">
                        <label class="form-label form-label-sm mb-1">Drug Name</label>
                        <div class="drug-name-wrap">
                            <input type="text" name="name" id="drug_name" class="form-control form-control-sm"
                                   placeholder="Type to search…" autocomplete="off" required>
                            <span class="drug-ai-spinner" id="drug-ai-spinner">
                                <span class="spinner-border spinner-border-sm"></span>
                            </span>
                            <div id="drug-name-dropdown" class="tag-dropdown"></div>
                        </div>
                    </div>
                    <div class="col-sm-2">
                        <label class="form-label form-label-sm mb-1">Route</label>
                        <select name="type" id="drug_type" class="form-select form-select-sm">
                            @foreach($drugTypes as $dt)
                                <option value="{{ $dt }}" @selected($dt === 'Oral')>{{ $dt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-1">
                        <label class="form-label form-label-sm mb-1">Dose</label>
                        <input type="text" name="dose" id="drug_dose" class="form-control form-control-sm"
                               placeholder="e.g. 500" required maxlength="50">
                    </div>
                    <div class="col-sm-2">
                        <label class="form-label form-label-sm mb-1">Unit</label>
                        <select name="unit" id="drug_unit" class="form-select form-select-sm">
                            @foreach($drugUnits as $du)
                                <option value="{{ $du }}">{{ $du }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-2">
                        <label class="form-label form-label-sm mb-1">Frequency</label>
                        <select name="frequency" id="drug_frequency" class="form-select form-select-sm">
                            @foreach($drugFreqs as $df)
                                <option value="{{ $df }}">{{ $df }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-2">
                        <label class="form-label form-label-sm mb-1">Duration</label>
                        <div class="dur-group input-group input-group-sm" id="drug-dur-group">
                            <input type="text" inputmode="numeric" class="form-control form-control-sm dur-qty" value="30" style="max-width:58px;">
                            <select class="form-select form-select-sm dur-unit">
                                <option value="days">days</option>
                                <option value="weeks">weeks</option>
                                <option value="months">months</option>
                            </select>
                            <input type="hidden" name="duration" value="30 days">
                        </div>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-lg me-1"></i>Add
                        </button>
                    </div>
                </form>
                @endunless

                {{-- Drugs table --}}
                <div id="drug-empty"
                     class="text-center py-4 text-muted border rounded {{ $clinicDrugs->isNotEmpty() ? 'd-none' : '' }}">
                    <i class="bi bi-capsule" style="font-size:2rem;opacity:.15;"></i>
                    <p class="mt-2 small mb-0">No drugs added yet</p>
                </div>

                <table id="drug-table"
                       class="table table-sm table-bordered mb-0 {{ $clinicDrugs->isEmpty() ? 'd-none' : '' }}">
                    <thead class="table-light">
                        <tr>
                            <th style="width:8%">Type</th>
                            <th>Drug</th>
                            <th style="width:8%">Dose</th>
                            <th style="width:7%">Unit</th>
                            <th style="width:9%">Freq.</th>
                            <th style="width:9%">Duration</th>
                            @unless($drugReadonly)<th style="width:8%"></th>@endunless
                        </tr>
                    </thead>
                    <tbody id="drug-tbody">
                        @foreach($clinicDrugs as $drug)
                        <tr id="drug-row-{{ $drug->id }}">
                            <td class="drug-cell-type">{{ $drug->type }}</td>
                            <td class="drug-cell-name">{{ $drug->name }}</td>
                            <td class="drug-cell-dose">{{ $drug->dose }}</td>
                            <td class="drug-cell-unit">{{ $drug->unit }}</td>
                            <td class="drug-cell-freq">{{ $drug->frequency }}</td>
                            <td class="drug-cell-dur">{{ $drug->duration ?? '30 days' }}</td>
                            @unless($drugReadonly)
                            <td class="text-end text-nowrap">
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary py-0 px-1 drug-edit-btn"
                                        data-id="{{ $drug->id }}"
                                        data-duration="{{ $drug->duration ?? '30 days' }}"
                                        data-url="{{ route('clinical.doctor.drug.update', [$unitView->id, $drug->id]) }}">
                                    <i class="bi bi-pencil" style="font-size:.7rem;"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger py-0 px-1 ms-1 drug-del-btn"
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
            </div>

            {{-- ── Tab 2: Change List ───────────────────────────────────── --}}
            <div class="tab-pane fade" id="drug-changes-pane" role="tabpanel">

                <div id="change-empty" class="text-center py-4 text-muted {{ $allDrugChanges->isNotEmpty() ? 'd-none' : '' }}">
                    <i class="bi bi-clock-history" style="font-size:2rem;opacity:.15;"></i>
                    <p class="mt-2 small mb-0">No changes recorded yet</p>
                </div>

                <div id="change-table-wrap" class="{{ $allDrugChanges->isEmpty() ? 'd-none' : '' }}">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:70px;">Action</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody id="change-tbody">
                            @foreach($allDrugChanges as $ch)
                            <tr class="change-row">
                                <td class="align-middle">
                                    @if($ch->action === 'added')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Added</span>
                                    @elseif($ch->action === 'edited')
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Edited</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">D/C</span>
                                    @endif
                                </td>
                                <td class="small text-secondary">{{ $ch->toSentence() }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div id="change-pager" class="d-flex align-items-center justify-content-between px-2 py-2 border-top bg-light" style="font-size:.78rem;color:#6b7280;display:none!important;">
                        <span id="change-pager-info"></span>
                        <div class="d-flex gap-1">
                            <button class="btn btn-sm btn-outline-secondary py-0 px-2" id="change-prev">
                                <i class="bi bi-chevron-left" style="font-size:.7rem;"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-secondary py-0 px-2" id="change-next">
                                <i class="bi bi-chevron-right" style="font-size:.7rem;"></i>
                            </button>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ── Tab 3: Clinic Visit Summary ────────────────────────────── --}}
            <div class="tab-pane fade" id="visit-summary-pane" role="tabpanel">
                @if($summaryVisits->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-journal-medical" style="font-size:2.5rem;opacity:.12;"></i>
                        <p class="mt-2 small mb-0">No clinic visits recorded yet</p>
                    </div>
                @else
                    <div class="accordion accordion-flush" id="visitSummaryAccordion">
                    @foreach($summaryVisits as $idx => $sv)
                    @php
                        $svNote   = $sv->note;
                        $svDrugs  = $sv->drugs->where('section', 'clinic')->values();
                        [$svCatLabel, $svCatCls] = $catBadge[$sv->category] ?? [$sv->category, 'bg-secondary-subtle text-secondary border-secondary-subtle'];
                        $isFirst  = $idx === 0;
                        $isCurrent = $sv->id === $visit->id;
                    @endphp
                    <div class="accordion-item border-0 {{ $idx > 0 ? 'border-top' : '' }}" data-vs-index="{{ $idx }}">
                        <h2 class="accordion-header">
                            <button class="accordion-button {{ $isFirst ? '' : 'collapsed' }} fw-semibold py-3 px-0"
                                    type="button" data-bs-toggle="collapse"
                                    data-bs-target="#vs-collapse-{{ $sv->id }}"
                                    aria-expanded="{{ $isFirst ? 'true' : 'false' }}">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle"
                                          style="font-size:.7rem;">
                                        #{{ $sv->visit_number }}
                                    </span>
                                    <span class="small text-dark fw-semibold">
                                        {{ $sv->visit_date->format('d M Y') }}
                                    </span>
                                    <span class="badge border {{ $svCatCls }}" style="font-size:.7rem;">
                                        {{ $svCatLabel }}
                                    </span>
                                    @if($isCurrent)
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:.7rem;">
                                            Current Visit
                                        </span>
                                    @endif
                                </div>
                            </button>
                        </h2>
                        <div id="vs-collapse-{{ $sv->id }}"
                             class="accordion-collapse collapse {{ $isFirst ? 'show' : '' }}"
                             data-bs-parent="#visitSummaryAccordion">
                            <div class="accordion-body px-0 pt-0 pb-3">

                                {{-- Vitals row --}}
                                @if($sv->height || $sv->weight || $sv->bp_systolic || $sv->clinic_number)
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    @if($sv->clinic_number)
                                        <span class="info-chip"><i class="bi bi-tag me-1 text-muted"></i>Clinic No: <strong>{{ $sv->clinic_number }}</strong></span>
                                    @endif
                                    @if($sv->height)
                                        <span class="info-chip"><i class="bi bi-arrow-up-short text-muted"></i>{{ $sv->height }} cm</span>
                                    @endif
                                    @if($sv->weight)
                                        <span class="info-chip"><i class="bi bi-speedometer2 me-1 text-muted"></i>{{ $sv->weight }} kg</span>
                                    @endif
                                    @if($sv->bp_systolic && $sv->bp_diastolic)
                                        <span class="info-chip"><i class="bi bi-heart-pulse me-1 text-danger"></i>{{ $sv->bp_systolic }}/{{ $sv->bp_diastolic }} mmHg</span>
                                    @endif
                                </div>
                                @endif

                                @if($svNote)
                                <div class="row g-3">
                                    {{-- Presenting Complaints --}}
                                    @if(!empty($svNote->presenting_complaints))
                                    <div class="col-12 col-md-6">
                                        <p class="section-label mb-1">Presenting Complaints</p>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($svNote->presenting_complaints as $item)
                                                <span class="tag-pill">{{ $item }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif

                                    {{-- Past Medical History --}}
                                    @if(!empty($svNote->past_medical_history))
                                    <div class="col-12 col-md-6">
                                        <p class="section-label mb-1">Past Medical History</p>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($svNote->past_medical_history as $item)
                                                <span class="tag-pill">{{ $item }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif

                                    {{-- Past Surgical History --}}
                                    @if(!empty($svNote->past_surgical_history))
                                    <div class="col-12 col-md-6">
                                        <p class="section-label mb-1">Past Surgical History</p>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($svNote->past_surgical_history as $item)
                                                <span class="tag-pill">{{ $item }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif

                                    {{-- General Examination --}}
                                    @if(!empty($svNote->general_looking))
                                    <div class="col-12 col-md-6">
                                        <p class="section-label mb-1">General Examination</p>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($svNote->general_looking as $item)
                                                <span class="tag-pill">{{ $item }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif

                                    {{-- Pulse Rate --}}
                                    @if($svNote->pulse_rate)
                                    <div class="col-6 col-md-3">
                                        <p class="section-label mb-1">Pulse Rate</p>
                                        <span class="tag-pill"><i class="bi bi-activity me-1"></i>{{ $svNote->pulse_rate }} bpm</span>
                                    </div>
                                    @endif

                                    {{-- Management Instructions --}}
                                    @if(!empty($svNote->management_instruction))
                                    <div class="col-12">
                                        <p class="section-label mb-1">Management Instructions</p>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($svNote->management_instruction as $item)
                                                <span class="tag-pill">{{ $item }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif
                                </div>
                                @endif

                                {{-- Clinic Drugs --}}
                                @if($svDrugs->isNotEmpty())
                                <div class="mt-3">
                                    <p class="section-label mb-1">Clinic Drugs</p>
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Type</th>
                                                <th>Drug</th>
                                                <th>Dose</th>
                                                <th>Unit</th>
                                                <th>Freq.</th>
                                                <th>Duration</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($svDrugs as $d)
                                            <tr>
                                                <td class="small">{{ $d->type }}</td>
                                                <td class="small fw-semibold">{{ $d->name }}</td>
                                                <td class="small">{{ $d->dose }}</td>
                                                <td class="small">{{ $d->unit }}</td>
                                                <td class="small">{{ $d->frequency }}</td>
                                                <td class="small">{{ $d->duration ?? '30 days' }}</td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @endif

                                {{-- Investigations --}}
                                @if($sv->investigations->isNotEmpty())
                                <div class="mt-3">
                                    <p class="section-label mb-1">Investigations</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach($sv->investigations as $inv)
                                            <span class="info-chip">
                                                <strong>{{ $inv->name }}</strong>: {{ $inv->value }}
                                                <span class="text-muted ms-1" style="font-size:.72rem;">
                                                    {{ \Carbon\Carbon::parse($inv->recorded_at)->format('d M Y') }}
                                                </span>
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                                @endif

                                @if(!$svNote && $svDrugs->isEmpty() && $sv->investigations->isEmpty())
                                    <p class="text-muted small mb-0 mt-1">No clinical notes recorded for this visit.</p>
                                @endif

                            </div>
                        </div>
                    </div>
                    @endforeach
                    </div>

                    {{-- Pagination controls --}}
                    <div id="vs-pagination"
                         class="d-flex align-items-center justify-content-between px-0 pt-3 mt-1 border-top"
                         style="display:none!important;">
                        <span id="vs-pager-info" class="small text-muted"></span>
                        <div class="d-flex gap-1" id="vs-pager-btns"></div>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>

{{-- Edit Drug modal --}}
@unless($drugReadonly)
    <div class="modal fade" id="drugEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-success"></i>Edit Drug</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="drug-edit-form">
                        <input type="hidden" id="edit_drug_id">
                        <input type="hidden" id="edit_drug_url">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label form-label-sm">Drug Name</label>
                                <div class="drug-name-wrap">
                                    <input type="text" name="name" id="edit_name" class="form-control form-control-sm"
                                           autocomplete="off" required>
                                    <span class="drug-ai-spinner" id="edit-drug-ai-spinner">
                                        <span class="spinner-border spinner-border-sm"></span>
                                    </span>
                                    <div id="edit-drug-name-dropdown" class="tag-dropdown"></div>
                                </div>
                            </div>
                            <div class="col-4">
                                <label class="form-label form-label-sm">Route</label>
                                <select name="type" id="edit_type" class="form-select form-select-sm">
                                    @foreach($drugTypes as $dt)
                                        <option value="{{ $dt }}">{{ $dt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label form-label-sm">Dose</label>
                                <input type="text" name="dose" id="edit_dose" class="form-control form-control-sm"
                                       required maxlength="50">
                            </div>
                            <div class="col-4">
                                <label class="form-label form-label-sm">Unit</label>
                                <select name="unit" id="edit_unit" class="form-select form-select-sm">
                                    @foreach($drugUnits as $du)
                                        <option value="{{ $du }}">{{ $du }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-8">
                                <label class="form-label form-label-sm">Frequency</label>
                                <select name="frequency" id="edit_frequency" class="form-select form-select-sm">
                                    @foreach($drugFreqs as $df)
                                        <option value="{{ $df }}">{{ $df }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label form-label-sm">Duration</label>
                                <div class="dur-group input-group input-group-sm" id="edit-dur-group">
                                    <input type="text" inputmode="numeric" class="form-control form-control-sm dur-qty" value="30" style="max-width:58px;">
                                    <select class="form-select form-select-sm dur-unit">
                                        <option value="days">days</option>
                                        <option value="weeks">weeks</option>
                                        <option value="months">months</option>
                                    </select>
                                    <input type="hidden" name="duration" value="30 days">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-success" id="drug-edit-save-btn">
                        <i class="bi bi-check-lg me-1"></i>Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>
@endunless

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var PER_PAGE  = 10;
    var accordion = document.getElementById('visitSummaryAccordion');
    if (!accordion) return;

    var items = Array.from(accordion.querySelectorAll('.accordion-item[data-vs-index]'));
    var total = items.length;
    if (total <= PER_PAGE) return; // no pagination needed

    var pagination = document.getElementById('vs-pagination');
    var infoEl     = document.getElementById('vs-pager-info');
    var btnsEl     = document.getElementById('vs-pager-btns');
    if (!pagination || !infoEl || !btnsEl) return;

    pagination.style.removeProperty('display'); // override the display:none!important

    var currentPage = 1;
    var totalPages  = Math.ceil(total / PER_PAGE);

    function renderPage(page) {
        currentPage = page;
        var start = (page - 1) * PER_PAGE;
        var end   = start + PER_PAGE;

        items.forEach(function (item, i) {
            item.style.display = (i >= start && i < end) ? '' : 'none';
        });

        // Collapse all open panels on page change to avoid stale open state
        accordion.querySelectorAll('.accordion-collapse.show').forEach(function (panel) {
            panel.classList.remove('show');
        });
        accordion.querySelectorAll('.accordion-button:not(.collapsed)').forEach(function (btn) {
            btn.classList.add('collapsed');
            btn.setAttribute('aria-expanded', 'false');
        });
        // Open the first visible item on the new page
        var firstVisible = items[start];
        if (firstVisible) {
            var btn    = firstVisible.querySelector('.accordion-button');
            var panel  = firstVisible.querySelector('.accordion-collapse');
            if (btn && panel) {
                btn.classList.remove('collapsed');
                btn.setAttribute('aria-expanded', 'true');
                panel.classList.add('show');
            }
        }

        infoEl.textContent = 'Showing ' + (start + 1) + '–' + Math.min(end, total) + ' of ' + total + ' visits';
        renderButtons();
    }

    function renderButtons() {
        btnsEl.innerHTML = '';

        // Prev
        var prev = document.createElement('button');
        prev.className = 'btn btn-sm btn-outline-secondary py-0 px-2';
        prev.disabled  = currentPage === 1;
        prev.innerHTML = '<i class="bi bi-chevron-left" style="font-size:.7rem;"></i>';
        prev.addEventListener('click', function () { if (currentPage > 1) renderPage(currentPage - 1); });
        btnsEl.appendChild(prev);

        // Page number buttons (show at most 5 around current)
        var startBtn = Math.max(1, currentPage - 2);
        var endBtn   = Math.min(totalPages, startBtn + 4);
        startBtn     = Math.max(1, endBtn - 4);

        for (var p = startBtn; p <= endBtn; p++) {
            (function (pageNum) {
                var btn = document.createElement('button');
                btn.className = 'btn btn-sm py-0 px-2 ' + (pageNum === currentPage ? 'btn-primary' : 'btn-outline-secondary');
                btn.textContent = pageNum;
                btn.addEventListener('click', function () { renderPage(pageNum); });
                btnsEl.appendChild(btn);
            })(p);
        }

        // Next
        var next = document.createElement('button');
        next.className = 'btn btn-sm btn-outline-secondary py-0 px-2';
        next.disabled  = currentPage === totalPages;
        next.innerHTML = '<i class="bi bi-chevron-right" style="font-size:.7rem;"></i>';
        next.addEventListener('click', function () { if (currentPage < totalPages) renderPage(currentPage + 1); });
        btnsEl.appendChild(next);
    }

    renderPage(1);
});
</script>
<script>
(function () {
    'use strict';

    const CSRF            = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const STORE_URL       = "{{ route('clinical.doctor.drug.store', [$unitView->id, $visit->id]) }}";
    const DRUG_SEARCH_URL = "{{ route('drugs.search') }}";
    const AI_DEFAULTS_URL = "{{ route('drug.defaults') }}";

    const addForm      = document.getElementById('drug-add-form');
    const drugTbody    = document.getElementById('drug-tbody');
    const drugTable    = document.getElementById('drug-table');
    const drugEmpty    = document.getElementById('drug-empty');
    const countBadge   = document.getElementById('drug-count-badge');
    const changeBadge  = document.getElementById('change-count-badge');
    const changeEmpty  = document.getElementById('change-empty');
    const changeTbody  = document.getElementById('change-tbody');
    const changeWrap   = document.getElementById('change-table-wrap');

    function escHtml(s) {
        return String(s)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function incBadge(el) {
        el.textContent = String(parseInt(el.textContent || '0') + 1);
    }
    function decBadge(el) {
        el.textContent = String(Math.max(0, parseInt(el.textContent || '0') - 1));
    }

    // ── AI autofill flash animation ──────────────────────────────────────────
    function flashField(el) {
        el.classList.remove('ai-filled');
        void el.offsetWidth; // reflow
        el.classList.add('ai-filled');
    }

    // ── Fetch AI defaults and fill form fields ───────────────────────────────
    async function applyAiDefaults(drugName, fields, spinner, hint) {
        spinner.style.display = 'inline';
        if (hint) hint.style.display = 'none';
        try {
            const url  = `${AI_DEFAULTS_URL}?name=${encodeURIComponent(drugName)}`;
            const data = await fetch(url, { headers: { Accept: 'application/json' } }).then(r => r.json());
            if (data.error) return;

            if (data.type      && fields.type)          { fields.type.value      = data.type;      flashField(fields.type); }
            if (data.dose      && fields.dose)          { fields.dose.value      = data.dose;      flashField(fields.dose); }
            if (data.unit      && fields.unit)          { fields.unit.value      = data.unit;      flashField(fields.unit); }
            if (data.frequency && fields.frequency)     { fields.frequency.value = data.frequency; flashField(fields.frequency); }
            if (data.duration  && fields.durationGroup) { setDurationGroup(fields.durationGroup, data.duration); flashField(fields.durationGroup.querySelector('.dur-qty')); }

            if (hint && (data.dose || data.unit || data.frequency)) hint.style.display = 'block';
        } catch (_) {
            // silently ignore — user fills manually
        } finally {
            spinner.style.display = 'none';
        }
    }

    // ── Drug name autocomplete + AI trigger (shared for add & edit) ──────────
    function wireNameAutocomplete(input, dropdown, spinner, hint, fields) {
        let timer;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            const q = this.value.trim();
            if (hint) hint.style.display = 'none';
            if (q.length < 1) { dropdown.style.display = 'none'; dropdown.innerHTML = ''; return; }
            timer = setTimeout(async () => {
                try {
                    const url   = `${DRUG_SEARCH_URL}?q=${encodeURIComponent(q)}`;
                    const items = await fetch(url, { headers: { Accept: 'application/json' } }).then(r => r.json());
                    if (!items.length) { dropdown.style.display = 'none'; return; }
                    dropdown.innerHTML = items.map(t =>
                        `<div class="dd-item" data-val="${escHtml(t)}">${escHtml(t)}</div>`
                    ).join('');
                    dropdown.style.display = 'block';
                } catch (_) { dropdown.style.display = 'none'; }
            }, 250);
        });

        // On selection — fill name then call AI
        dropdown.addEventListener('mousedown', function (e) {
            const item = e.target.closest('.dd-item');
            if (!item) return;
            e.preventDefault();
            input.value = item.dataset.val;
            dropdown.style.display = 'none';
            // Trigger AI defaults
            applyAiDefaults(item.dataset.val, fields, spinner, hint);
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('#' + input.id) && !dropdown.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    }

    wireDurationGroup(document.getElementById('drug-dur-group'));
    wireDurationGroup(document.getElementById('edit-dur-group'));

    const addNameInput = document.getElementById('drug_name');
    const addNameDd    = document.getElementById('drug-name-dropdown');
    const addSpinner   = document.getElementById('drug-ai-spinner');
    if (addNameInput) {
        wireNameAutocomplete(addNameInput, addNameDd, addSpinner, null, {
            type:          document.getElementById('drug_type'),
            dose:          document.getElementById('drug_dose'),
            unit:          document.getElementById('drug_unit'),
            frequency:     document.getElementById('drug_frequency'),
            durationGroup: document.getElementById('drug-dur-group'),
        });
    }

    const editNameInput = document.getElementById('edit_name');
    const editNameDd    = document.getElementById('edit-drug-name-dropdown');
    const editSpinner   = document.getElementById('edit-drug-ai-spinner');
    if (editNameInput) {
        wireNameAutocomplete(editNameInput, editNameDd, editSpinner, null, {
            type:          document.getElementById('edit_type'),
            dose:          document.getElementById('edit_dose'),
            unit:          document.getElementById('edit_unit'),
            frequency:     document.getElementById('edit_frequency'),
            durationGroup: document.getElementById('edit-dur-group'),
        });
    }

    // ── Helpers ──────────────────────────────────────────────────────────────
    function buildActionCell(id, updateUrl, deleteUrl, duration) {
        return `<td class="text-end text-nowrap">
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1 drug-edit-btn"
                    data-id="${id}" data-url="${escHtml(updateUrl)}" data-duration="${escHtml(duration || '30 days')}">
                <i class="bi bi-pencil" style="font-size:.7rem;"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 ms-1 drug-del-btn"
                    data-id="${id}" data-url="${escHtml(deleteUrl)}">
                <i class="bi bi-trash3" style="font-size:.7rem;"></i>
            </button>
        </td>`;
    }

    // ── Change list pagination ────────────────────────────────────────────────
    const CHANGE_PER_PAGE = 10;
    let changePage = 1;

    function renderChangePager() {
        if (!changeTbody) return;
        const rows  = Array.from(changeTbody.querySelectorAll('.change-row'));
        const total = Math.max(1, Math.ceil(rows.length / CHANGE_PER_PAGE));
        if (changePage > total) changePage = total;
        const start = (changePage - 1) * CHANGE_PER_PAGE;

        rows.forEach((r, i) => {
            r.style.display = (i >= start && i < start + CHANGE_PER_PAGE) ? '' : 'none';
        });

        const pager    = document.getElementById('change-pager');
        const infoEl   = document.getElementById('change-pager-info');
        const prevBtn  = document.getElementById('change-prev');
        const nextBtn  = document.getElementById('change-next');

        if (pager) {
            pager.style.cssText = total > 1 ? '' : 'display:none!important;';
            if (infoEl)  infoEl.textContent  = `Page ${changePage} of ${total} (${rows.length} entries)`;
            if (prevBtn) prevBtn.disabled = changePage === 1;
            if (nextBtn) nextBtn.disabled = changePage === total;
        }
    }

    const changePrevBtn = document.getElementById('change-prev');
    const changeNextBtn = document.getElementById('change-next');
    if (changePrevBtn) changePrevBtn.addEventListener('click', function () {
        if (changePage > 1) { changePage--; renderChangePager(); }
    });
    if (changeNextBtn) changeNextBtn.addEventListener('click', function () {
        const total = Math.max(1, Math.ceil(changeTbody.querySelectorAll('.change-row').length / CHANGE_PER_PAGE));
        if (changePage < total) { changePage++; renderChangePager(); }
    });

    renderChangePager();

    function prependChange(sentence, action) {
        if (changeEmpty) changeEmpty.classList.add('d-none');
        if (changeWrap)  changeWrap.classList.remove('d-none');

        const badgeMap = { added:'bg-success-subtle text-success border-success-subtle',
                           edited:'bg-warning-subtle text-warning border-warning-subtle',
                           deleted:'bg-danger-subtle text-danger border-danger-subtle' };
        const labelMap = { added:'Added', edited:'Edited', deleted:'D/C' };

        const tr = document.createElement('tr');
        tr.className = 'change-row';
        tr.innerHTML = `
            <td class="align-middle">
                <span class="badge border ${badgeMap[action] ?? ''}">${labelMap[action] ?? action}</span>
            </td>
            <td class="small text-secondary">${escHtml(sentence)}</td>`;

        if (changeTbody) changeTbody.prepend(tr);
        incBadge(changeBadge);
        changePage = 1;
        renderChangePager();
    }

    // ── Add drug ─────────────────────────────────────────────────────────────
    if (addForm) {
        addForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const body = Object.fromEntries(new FormData(addForm).entries());
            try {
                const res = await fetch(STORE_URL, {
                    method: 'POST',
                    headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN':CSRF, Accept:'application/json' },
                    body: JSON.stringify(body),
                });
                const data = await res.json();
                if (!data.ok) return;

                const d = data.drug;
                const actionCellHtml = buildActionCell(
                    d.id,
                    "{{ url('clinical/' . $unitView->id . '/drug') }}/" + d.id,
                    "{{ url('clinical/' . $unitView->id . '/drug') }}/" + d.id,
                    d.duration
                );

                const tr = document.createElement('tr');
                tr.id = 'drug-row-' + d.id;
                tr.innerHTML = `
                    <td class="drug-cell-type">${escHtml(d.type)}</td>
                    <td class="drug-cell-name">${escHtml(d.name)}</td>
                    <td class="drug-cell-dose">${escHtml(d.dose)}</td>
                    <td class="drug-cell-unit">${escHtml(d.unit)}</td>
                    <td class="drug-cell-freq">${escHtml(d.frequency)}</td>
                    <td class="drug-cell-dur">${escHtml(d.duration || '30 days')}</td>
                    <td><span class="badge bg-success-subtle text-success border border-success-subtle">Available</span></td>
                    ${actionCellHtml}`;
                drugTbody.appendChild(tr);

                drugEmpty.classList.add('d-none');
                drugTable.classList.remove('d-none');
                incBadge(countBadge);
                prependChange(data.drug.change ?? '', 'added');

                addForm.reset();
                document.getElementById('drug_type').value = 'Oral';
                setDurationGroup(document.getElementById('drug-dur-group'), '30 days');
            } catch (err) { console.error(err); }
        });
    }

    // ── Edit drug (open modal) ────────────────────────────────────────────────
    if (drugTbody) {
        drugTbody.addEventListener('click', function (e) {
            const editBtn = e.target.closest('.drug-edit-btn');
            if (editBtn) {
                const row = document.getElementById('drug-row-' + editBtn.dataset.id);
                document.getElementById('edit_drug_id').value  = editBtn.dataset.id;
                document.getElementById('edit_drug_url').value = editBtn.dataset.url;
                document.getElementById('edit_type').value      = row.querySelector('.drug-cell-type').textContent.trim();
                document.getElementById('edit_name').value      = row.querySelector('.drug-cell-name').textContent.trim();
                document.getElementById('edit_dose').value      = row.querySelector('.drug-cell-dose').textContent.trim();
                document.getElementById('edit_unit').value      = row.querySelector('.drug-cell-unit').textContent.trim();
                document.getElementById('edit_frequency').value = row.querySelector('.drug-cell-freq').textContent.trim();
                setDurationGroup(document.getElementById('edit-dur-group'), editBtn.dataset.duration || '30 days');
                new bootstrap.Modal(document.getElementById('drugEditModal')).show();
            }
        });
    }

    // ── Save edit ────────────────────────────────────────────────────────────
    const saveEditBtn = document.getElementById('drug-edit-save-btn');
    if (saveEditBtn) {
        saveEditBtn.addEventListener('click', async function () {
            const form    = document.getElementById('drug-edit-form');
            const url     = document.getElementById('edit_drug_url').value;
            const id      = document.getElementById('edit_drug_id').value;
            const body = Object.fromEntries(new FormData(form).entries());
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                        'X-HTTP-Method-Override': 'PATCH',
                    },
                    body: JSON.stringify(body),
                });
                const data = await res.json();
                if (!data.ok) return;

                const d   = data.drug;
                const row = document.getElementById('drug-row-' + id);
                if (row) {
                    row.querySelector('.drug-cell-type').textContent = d.type;
                    row.querySelector('.drug-cell-name').textContent = d.name;
                    row.querySelector('.drug-cell-dose').textContent = d.dose;
                    row.querySelector('.drug-cell-unit').textContent = d.unit;
                    row.querySelector('.drug-cell-freq').textContent = d.frequency;
                    row.querySelector('.drug-cell-dur').textContent  = d.duration || '30 days';
                    const eb = row.querySelector('.drug-edit-btn');
                    if (eb) eb.dataset.duration = d.duration || '30 days';
                }
                prependChange(data.change, 'edited');
                bootstrap.Modal.getInstance(document.getElementById('drugEditModal')).hide();
            } catch (err) { console.error(err); }
        });
    }

    // ── Delete drug ──────────────────────────────────────────────────────────
    if (drugTbody) {
        drugTbody.addEventListener('click', async function (e) {
            const delBtn = e.target.closest('.drug-del-btn');
            if (!delBtn) return;
            if (!confirm('Remove this drug from the chart?')) return;

            const url = delBtn.dataset.url;
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN':CSRF, Accept:'application/json',
                               'Content-Type':'application/json' },
                });
                const data = await res.json();
                if (!data.ok) return;

                const row = document.getElementById('drug-row-' + delBtn.dataset.id);
                if (row) row.remove();
                decBadge(countBadge);
                prependChange(data.change, 'deleted');
                if (!drugTbody.querySelector('tr')) {
                    drugTable.classList.add('d-none');
                    drugEmpty.classList.remove('d-none');
                }
            } catch (err) { console.error(err); }
        });
    }


})();
</script>

@endpush
@endif

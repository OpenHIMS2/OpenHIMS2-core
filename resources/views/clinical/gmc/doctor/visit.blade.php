@extends('layouts.clinical')
@section('title', $pageTitle ?? "Today's Visit")

{{--
  GMC — Doctor Visit
  ────────────────────────────────────────────────────────────────────────────
  This page is assembled from registered components (see /admin/components).
  What remains here is the page's own material: the patient header, the allergy
  list and the End Visit action. Everything clinical is a component call:

    <x-ohims.terminology-input>  ×11   history + examination boxes
    <x-ohims.blood-pressure>            BP-VITAL
    <x-ohims.investigations>            INV-LAB
    <x-ohims.clinic-drugs>              DRG-CLINIC
    <x-ohims.management-drugs>          DRG-MGMT

  Edit the component, not this page — a change here reaches one view, a change
  in the component reaches every view that calls it.
--}}

@push('styles')
<style>
    @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.25} }
    .blink-dot { animation: blink 1s ease-in-out infinite; display:inline-block; }
    .info-chip { background:#f1f5f9; border-radius:.5rem; padding:.35rem .75rem; font-size:.8rem; }
    .allergy-card { background:#fff0f3; border:1px solid #ffc0c0; }
    .section-label { font-size:.75rem; font-weight:600; text-transform:uppercase;
                     letter-spacing:.05em; color:#64748b; margin-bottom:.5rem; }
</style>
@endpush

@section('content')
<div class="row justify-content-center">
<div class="col-lg-9 col-xl-8">

    {{-- Back nav + header --}}
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="{{ route('clinical.doctor.patient-history', [$unitView->id, $visit->patient_id]) }}"
           class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0">Today's Visit</h4>
            <p class="text-muted mb-0 small">
                {{ $unitView->unit->name }} &bull; {{ $unitView->unit->institution->name }}
            </p>
        </div>
    </div>

    {{-- Patient header card --}}
    @php
    $catLabels = [
        'opd'                    => ['OPD Patient',            'bi-hospital',         'primary'],
        'new_clinic_visit'       => ['New Clinic Visit',       'bi-person-plus-fill', 'success'],
        'recurrent_clinic_visit' => ['Recurrent Clinic Visit', 'bi-arrow-repeat',     'info'],
        'urgent'                 => ['Urgent Patient',         'bi-person-badge-fill','danger'],
    ];
    [$catLabel, $catIcon, $catColor] = $catLabels[$visit->category] ?? ['—', 'bi-dash', 'secondary'];
    @endphp

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center fw-bold text-primary flex-shrink-0"
                     style="width:3rem;height:3rem;font-size:1.1rem;">
                    {{ $visit->visit_number }}
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-0">{{ $visit->patient->name }}</h5>
                    <div class="text-muted small">
                        {{ $visit->patient->phn ?? '—' }}
                        <span class="mx-1">·</span>
                        {{ $visit->patient->computed_age ?? '—' }} yrs /
                        {{ ucfirst($visit->patient->gender) }}
                    </div>
                </div>
                @if($visit->status === 'in_progress')
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle fs-6 py-2 px-3">
                        <span class="blink-dot me-1">●</span>In Progress
                    </span>
                @elseif($visit->status === 'waiting')
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-6 py-2 px-3">
                        Waiting
                    </span>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="info-chip">
                    <i class="bi bi-calendar3 me-1 text-muted"></i>{{ $visit->visit_date->format('d F Y') }}
                </span>
                <span class="info-chip">
                    <i class="bi {{ $catIcon }} me-1 text-{{ $catColor }}"></i>{{ $catLabel }}
                </span>
                @if($visit->patient->nic)
                    <span class="info-chip">
                        <i class="bi bi-credit-card-2-front me-1 text-muted"></i>{{ $visit->patient->nic }}
                    </span>
                @endif
                @if($visit->patient->mobile)
                    <span class="info-chip">
                        <i class="bi bi-telephone me-1 text-muted"></i>{{ $visit->patient->mobile }}
                    </span>
                @endif
                @if($visit->clinic_number)
                    <span class="info-chip">
                        <i class="bi bi-hash me-1 text-muted"></i>{{ $visit->clinic_number }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- ── A. Demographics (new clinic visits only) ─────────────────────── --}}
    @if($visit->category === 'new_clinic_visit')
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom">
            <span class="fw-semibold">
                <i class="bi bi-person-vcard me-2 text-primary"></i>Patient Information
            </span>
        </div>
        <div class="card-body p-4">
            <div class="row g-2">
                <div class="col-6 col-md-4">
                    <div class="info-chip d-block">
                        <span class="text-muted d-block" style="font-size:.7rem;">Full Name</span>
                        <span class="fw-semibold">{{ $visit->patient->name ?? '—' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="info-chip d-block">
                        <span class="text-muted d-block" style="font-size:.7rem;">Age</span>
                        <span class="fw-semibold">{{ $visit->patient->computed_age ? $visit->patient->computed_age . ' yrs' : '—' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="info-chip d-block">
                        <span class="text-muted d-block" style="font-size:.7rem;">Sex</span>
                        <span class="fw-semibold">{{ $visit->patient->gender ? ucfirst($visit->patient->gender) : '—' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="info-chip d-block">
                        <span class="text-muted d-block" style="font-size:.7rem;">PHN Number</span>
                        <span class="fw-semibold">{{ $visit->patient->phn ?? '—' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="info-chip d-block">
                        <span class="text-muted d-block" style="font-size:.7rem;">Clinic Number</span>
                        <span class="fw-semibold">{{ $visit->clinic_number ?? '—' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="info-chip d-block">
                        <span class="text-muted d-block" style="font-size:.7rem;">Height (cm)</span>
                        <span class="fw-semibold">{{ $visit->height ?? '—' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="info-chip d-block">
                        <span class="text-muted d-block" style="font-size:.7rem;">Weight (kg)</span>
                        <span class="fw-semibold">{{ $visit->weight ?? '—' }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="info-chip d-block">
                        <span class="text-muted d-block" style="font-size:.7rem;">Contact</span>
                        <span class="fw-semibold">{{ $visit->patient->mobile ?? '—' }}</span>
                    </div>
                </div>
                <div class="col-12 col-md-8">
                    <div class="info-chip d-block">
                        <span class="text-muted d-block" style="font-size:.7rem;">Address</span>
                        <span class="fw-semibold">{{ $visit->patient->address ?? '—' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ── B. Allergies card ─────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4 allergy-card">
        <div class="card-header border-bottom" style="background:#fff0f3; border-color:#ffc0c0 !important;">
            <span class="fw-semibold">
                <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Allergies
            </span>
        </div>
        <div class="card-body p-4">
            {{-- Input --}}
            <div class="tag-input-wrap mb-3">
                <div class="input-group">
                    <input type="text" id="allergy-input" class="form-control"
                           placeholder="Type drug or allergen name…" autocomplete="off">
                    <button class="btn btn-danger" id="allergy-add-btn" type="button">
                        <i class="bi bi-plus-lg"></i> Add
                    </button>
                </div>
                <div class="tag-dropdown" id="allergy-dropdown"></div>
            </div>
            {{-- Existing tags --}}
            <div id="allergy-tags" class="tags-container">
                @forelse($visit->patient->allergies as $allergy)
                    <span class="tag-pill allergy-pill"
                          data-id="{{ $allergy->id }}">
                        {{ $allergy->allergen }}
                        <span class="remove-tag" data-allergy-id="{{ $allergy->id }}">&times;</span>
                    </span>
                @empty
                    <span class="text-muted small" id="no-allergies-msg">No known allergies recorded</span>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ── C. History ─────────────────────────────────────────────────────── --}}
    @php $note = $visit->note; @endphp
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
            <span class="fw-semibold">
                <i class="bi bi-clipboard2-pulse me-2 text-primary"></i>Clinical History
            </span>
            <span class="save-indicator"><i class="bi bi-check-circle-fill me-1"></i>Saved</span>
        </div>
        <div class="card-body p-4">

            <x-ohims.terminology-input
                code="TERM-PC"
                label="Presenting Complaints"
                category="presenting_complaints"
                field="presenting_complaints"
                pair-with="duration"
                pair-category="complaint_durations"
                connector="×"
                join="x"
                placeholder="Complaint…"
                pair-placeholder="e.g. 5 days"
                :initial="$note?->presenting_complaints ?? []"
                :save-url="route('clinical.doctor.save-notes', [$unitView->id, $visit->id])"
                :storage-key="'v' . $visit->id" />

            <x-ohims.terminology-input
                code="TERM-PMH"
                label="Past Medical History"
                category="past_medical_history"
                field="past_medical_history"
                pair-with="years"
                pair-category="complaint_durations"
                connector="for"
                join="for"
                placeholder="Condition…"
                pair-placeholder="e.g. 5 years"
                :initial="$note?->past_medical_history ?? []"
                :save-url="route('clinical.doctor.save-notes', [$unitView->id, $visit->id])"
                :storage-key="'v' . $visit->id" />

            <x-ohims.terminology-input
                code="TERM-PSH"
                label="Past Surgical History"
                category="past_surgical_history"
                field="past_surgical_history"
                pair-with="when"
                connector="on"
                join="on"
                placeholder="Procedure…"
                pair-placeholder="e.g. 2010"
                :initial="$note?->past_surgical_history ?? []"
                :save-url="route('clinical.doctor.save-notes', [$unitView->id, $visit->id])"
                :storage-key="'v' . $visit->id" />

            <x-ohims.terminology-input
                code="TERM-SOCIAL"
                label="Social History"
                category="social_history"
                field="social_history"
                :initial="$note?->social_history ?? []"
                :save-url="route('clinical.doctor.save-notes', [$unitView->id, $visit->id])"
                :storage-key="'v' . $visit->id" />

            {{-- Menstrual history is asked of female patients only --}}
            @if($visit->patient->gender === 'female')
            <x-ohims.terminology-input
                code="TERM-MENSTRUAL"
                label="Menstrual History"
                category="menstrual_history"
                field="menstrual_history"
                :initial="$note?->menstrual_history ?? []"
                :save-url="route('clinical.doctor.save-notes', [$unitView->id, $visit->id])"
                :storage-key="'v' . $visit->id" />
            @endif

        </div>
    </div>

    {{-- ── D. Examination ─────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
            <span class="fw-semibold">
                <i class="bi bi-activity me-2 text-success"></i>Examination
            </span>
            <span class="save-indicator" id="exam-save-indicator">
                <i class="bi bi-check-circle-fill me-1"></i>Saved
            </span>
        </div>
        <div class="card-body p-4">

            <x-ohims.terminology-input
                code="TERM-GENERAL"
                label="General Examination"
                category="general_looking"
                field="general_looking"
                section-class="exam-tag-section"
                tags-class="exam-tags"
                :initial="$note?->general_looking ?? []"
                :save-url="route('clinical.doctor.save-notes', [$unitView->id, $visit->id])"
                :storage-key="'v' . $visit->id" />

            {{-- Pulse rate — a single number, not a terminology box --}}
            <div class="border-top pt-3 mt-3 mb-3">
                <div class="section-label">Pulse Rate</div>
                <div class="input-group" style="max-width:180px;">
                    <input type="number" id="pulse-rate-input" class="form-control form-control-sm"
                           min="0" max="350" placeholder="bpm"
                           value="{{ $note?->pulse_rate ?? '' }}">
                    <span class="input-group-text text-muted small">bpm</span>
                </div>
            </div>

            <div class="border-top pt-3 mt-1 mb-3">
                <x-ohims.blood-pressure
                    :visit="$visit"
                    :unit-view="$unitView"
                    :prev-visits="$prevVisits ?? collect()" />
            </div>

            {{-- Examination findings — one box per system. A box left untouched
                 stays "Normal findings": absence of a note is not absence of
                 an examination. --}}
            {{-- Written out one tag per box rather than looped: each box is its
                 own registered call site with its own short code, and a loop
                 would collapse five entries in the usage table into one. --}}
            @php
                $examDefault = fn (string $key) => $note && $note->{$key} !== null
                    ? $note->{$key}
                    : ['Normal findings'];
                $examSaveUrl = route('clinical.doctor.save-notes', [$unitView->id, $visit->id]);
            @endphp

            <div class="border-top pt-3 mt-1">
                <x-ohims.terminology-input
                    code="TERM-EX-CARDIO"
                    label="Cardiology Examination Findings"
                    category="cardiology_findings"
                    field="cardiology_findings"
                    section-class="exam-tag-section"
                    tags-class="exam-tags"
                    :initial="$examDefault('cardiology_findings')"
                    :save-url="$examSaveUrl"
                    :storage-key="'v' . $visit->id" />
            </div>

            <div class="border-top pt-3 mt-1">
                <x-ohims.terminology-input
                    code="TERM-EX-RESP"
                    label="Respiratory Examination Findings"
                    category="respiratory_findings"
                    field="respiratory_findings"
                    section-class="exam-tag-section"
                    tags-class="exam-tags"
                    :initial="$examDefault('respiratory_findings')"
                    :save-url="$examSaveUrl"
                    :storage-key="'v' . $visit->id" />
            </div>

            <div class="border-top pt-3 mt-1">
                <x-ohims.terminology-input
                    code="TERM-EX-ABDO"
                    label="Abdominal Examination Findings"
                    category="abdominal_findings"
                    field="abdominal_findings"
                    section-class="exam-tag-section"
                    tags-class="exam-tags"
                    :initial="$examDefault('abdominal_findings')"
                    :save-url="$examSaveUrl"
                    :storage-key="'v' . $visit->id" />
            </div>

            <div class="border-top pt-3 mt-1">
                <x-ohims.terminology-input
                    code="TERM-EX-NEURO"
                    label="Neurological Examination"
                    category="neurological_findings"
                    field="neurological_findings"
                    section-class="exam-tag-section"
                    tags-class="exam-tags"
                    :initial="$examDefault('neurological_findings')"
                    :save-url="$examSaveUrl"
                    :storage-key="'v' . $visit->id" />
            </div>

            <div class="border-top pt-3 mt-1">
                <x-ohims.terminology-input
                    code="TERM-EX-DERM"
                    label="Dermatological Findings"
                    category="dermatological_findings"
                    field="dermatological_findings"
                    section-class="exam-tag-section"
                    tags-class="exam-tags"
                    :initial="$examDefault('dermatological_findings')"
                    :save-url="$examSaveUrl"
                    :storage-key="'v' . $visit->id" />
            </div>

        </div>
    </div>

    {{-- ── E. Investigations ──────────────────────────────────────────────── --}}
    <x-ohims.investigations
        :visit="$visit"
        :unit-view="$unitView"
        :data="$allInvData ?? []" />

    {{-- ── F. Clinic Section ──────────────────────────────────────────────── --}}
    <x-ohims.clinic-drugs
        :visit="$visit"
        :unit-view="$unitView"
        :drugs="$clinicDrugs"
        :changes="$allDrugChanges"
        :prev-visits="$prevVisits ?? collect()" />

    {{-- ── G. Management ──────────────────────────────────────────────────── --}}
    <x-ohims.management-drugs
        :visit="$visit"
        :unit-view="$unitView"
        :drugs="$managementDrugs"
        :clinic-drugs="$clinicDrugs"
        :note="$note" />

    {{-- ── End Visit button ──────────────────────────────────────────────── --}}
    @if($visit->status !== 'visited')
        <div class="d-flex justify-content-end mb-4">
            <form id="end-visit-form" method="POST"
                  action="{{ route('clinical.doctor.end-visit', [$unitView->id, $visit->id]) }}">
                @csrf
                {{-- Populated by JS before submit; carries all current notes data --}}
                <input type="hidden" name="notes_json" id="end-visit-notes-json">
                <button type="button" class="btn btn-success btn-lg px-5" id="end-visit-btn">
                    <i class="bi bi-check-circle-fill me-2"></i>End Visit
                </button>
            </form>
        </div>
    @else
        <div class="d-flex justify-content-end mb-4">
            <span class="badge bg-success fs-6 py-2 px-4">
                <i class="bi bi-check-circle-fill me-1"></i>Visit Completed
            </span>
        </div>
    @endif

</div>
</div>

@endsection

@push('scripts')
{{-- ── Allergy IIFE (isolated to prevent cross-contamination from other JS) ── --}}
<script>
(function () {
    'use strict';

    const CSRF            = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const ADD_ALLERGY_URL = "{{ route('clinical.doctor.allergy.add', [$unitView->id, $visit->patient_id]) }}";
    const DEL_ALLERGY_BASE = "{{ url('clinical/' . $unitView->id . '/patient/' . $visit->patient_id . '/allergy') }}";
    const DRUG_SEARCH_URL = "{{ route('drugs.search') }}";

    const allergyInput = document.getElementById('allergy-input');
    const allergyAddBtn = document.getElementById('allergy-add-btn');
    const allergyTags   = document.getElementById('allergy-tags');
    const allergyDd     = document.getElementById('allergy-dropdown');

    if (!allergyInput || !allergyAddBtn || !allergyTags || !allergyDd) return;

    function debounce(fn, ms) {
        let t;
        return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
    }

    function showDropdown(dd, items, onSelect) {
        dd.innerHTML = '';
        if (!items.length) { dd.style.display = 'none'; return; }
        items.forEach(text => {
            const el = document.createElement('div');
            el.className = 'dd-item';
            el.textContent = text;
            el.addEventListener('mousedown', e => { e.preventDefault(); onSelect(text); });
            dd.appendChild(el);
        });
        dd.style.display = 'block';
    }

    function hideDropdown(dd) { dd.style.display = 'none'; }

    async function apiPost(url, body) {
        const r = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify(body),
        });
        return r.json();
    }

    async function apiDelete(url) {
        const r = await fetch(url, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
        });
        if (!r.ok) {
            const text = await r.text();
            throw new Error(`HTTP ${r.status}: ${text.slice(0, 120)}`);
        }
        return r.json();
    }

    function allergyTagExists(name) {
        return [...allergyTags.querySelectorAll('.tag-pill')]
            .some(p => p.dataset.allergen === name);
    }

    function renderAllergyTag(allergen, id) {
        const empty = allergyTags.querySelector('#no-allergies-msg');
        if (empty) empty.remove();

        const pill = document.createElement('span');
        pill.className = 'tag-pill allergy-pill';
        pill.dataset.allergen = allergen;
        pill.innerHTML = `${allergen.replace(/&/g,'&amp;').replace(/</g,'&lt;')} <span class="remove-tag">&times;</span>`;
        pill.querySelector('.remove-tag').addEventListener('click', () => deleteAllergy(id, pill));
        allergyTags.appendChild(pill);
    }

    function addAllergyFromInput(allergen) {
        allergen = allergen.trim();
        if (!allergen || allergyTagExists(allergen)) return;

        allergyInput.value = '';
        hideDropdown(allergyDd);

        confirmDialog({
            title: 'Add Allergy',
            body: `Add "${allergen}" to the allergy list?`,
            confirmText: 'Add',
            confirmClass: 'btn-primary',
            icon: 'bi-plus-circle-fill text-primary',
        }, async () => {
            try {
                const res = await apiPost(ADD_ALLERGY_URL, { allergen });
                if (res.ok) renderAllergyTag(allergen, res.id);
            } catch (e) { console.error('Add allergy failed', e); }
        });
    }

    function deleteAllergy(id, pill) {
        const allergen = pill.dataset.allergen ?? 'this allergy';
        confirmDialog({
            title: 'Remove Allergy',
            body: `Remove "${allergen}" from the allergy list?`,
            confirmText: 'Remove',
            confirmClass: 'btn-danger',
            icon: 'bi-trash3-fill text-danger',
        }, async () => {
            try {
                await apiDelete(`${DEL_ALLERGY_BASE}/${id}`);
                pill.remove();
                if (!allergyTags.querySelector('.tag-pill')) {
                    allergyTags.innerHTML = '<span id="no-allergies-msg" class="text-muted small">No known allergies recorded</span>';
                }
            } catch (e) {
                console.error('Delete allergy failed', e);
                alert('Could not remove allergy. Please try again.');
            }
        });
    }

    // Wire up existing allergy remove buttons (server-rendered)
    allergyTags.querySelectorAll('.tag-pill').forEach(pill => {
        const btn = pill.querySelector('.remove-tag');
        const id  = btn.dataset.allergyId;
        pill.dataset.allergen = pill.childNodes[0].textContent.trim();
        btn.addEventListener('click', () => deleteAllergy(id, pill));
    });

    allergyAddBtn.addEventListener('click', () => addAllergyFromInput(allergyInput.value));
    allergyInput.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); addAllergyFromInput(allergyInput.value); }
        if (e.key === 'Escape') hideDropdown(allergyDd);
    });
    allergyInput.addEventListener('blur', () => setTimeout(() => hideDropdown(allergyDd), 200));

    // Suggest from admin-managed drug names list
    const doAllergySearch = debounce(async q => {
        if (q.length < 1) { hideDropdown(allergyDd); return; }
        try {
            const url = `${DRUG_SEARCH_URL}?q=${encodeURIComponent(q)}`;
            const data = await fetch(url, { headers: { Accept: 'application/json' } }).then(r => r.json());
            const names = Array.isArray(data) ? data : [];
            showDropdown(allergyDd, names, name => addAllergyFromInput(name));
        } catch (_) { hideDropdown(allergyDd); }
    }, 300);

    allergyInput.addEventListener('input', () => doAllergySearch(allergyInput.value.trim()));

})(); // end allergy IIFE
</script>

{{-- ── End Visit: save all notes via AJAX, then submit form ───────────── --}}
<script>
(function () {
    var btn = document.getElementById('end-visit-btn');
    if (!btn) return;

    var CSRF           = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var SAVE_NOTES_URL = "{{ route('clinical.doctor.save-notes', [$unitView->id, $visit->id]) }}";

    btn.addEventListener('click', function () {
        confirmDialog({
            title: 'End Visit',
            body: 'Close this visit? This will mark the patient as Visited.',
            confirmText: 'End Visit',
            confirmClass: 'btn-success',
            icon: 'bi-check-circle-fill text-success',
        }, function () {
            // Collect all section tags from JS-memory registry (authoritative source,
            // registered by each section's DOMContentLoaded script).
            var data = {};
            var sections = window.__sectionTags || {};
            Object.keys(sections).forEach(function (key) {
                data[key] = sections[key]();
            });

            // Pulse rate is a plain <input>, not a tag section
            var pr = document.getElementById('pulse-rate-input');
            if (pr && pr.value !== '') {
                data.pulse_rate = parseInt(pr.value, 10);
            }

            // Store in hidden field as a server-side fallback
            document.getElementById('end-visit-notes-json').value = JSON.stringify(data);

            // First: save all notes in a single AJAX call (no beforeunload race)
            // Then: clear localStorage for this visit and submit the form
            var doSubmit = function () {
                try {
                    var prefix = 'phims_v{{ $visit->id }}_';
                    var toRemove = [];
                    for (var i = 0; i < localStorage.length; i++) {
                        var k = localStorage.key(i);
                        if (k && k.indexOf(prefix) === 0) toRemove.push(k);
                    }
                    toRemove.forEach(function (k) { localStorage.removeItem(k); });
                } catch(e) {}
                document.getElementById('end-visit-form').submit();
            };

            fetch(SAVE_NOTES_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(data),
            }).then(doSubmit).catch(doSubmit);
        });
    });
})();
</script>

{{-- ── Pulse rate save ── --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    var CSRF         = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var SAVE_URL     = "{{ route('clinical.doctor.save-notes', [$unitView->id, $visit->id]) }}";
    var PULSE_LS_KEY = 'phims_v{{ $visit->id }}_pulse_rate';
    var pulseInput   = document.getElementById('pulse-rate-input');
    if (!pulseInput) return;

    // Restore from localStorage if available (persists across reloads)
    var lsVal = null;
    try { lsVal = localStorage.getItem(PULSE_LS_KEY); } catch(e) {}
    if (lsVal !== null) {
        pulseInput.value = lsVal;
    }

    pulseInput.addEventListener('change', function() {
        var val = this.value !== '' ? parseInt(this.value, 10) : null;
        // Keep localStorage in sync
        try {
            if (this.value !== '') localStorage.setItem(PULSE_LS_KEY, this.value);
            else localStorage.removeItem(PULSE_LS_KEY);
        } catch(e) {}
        fetch(SAVE_URL, {
            method:  'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body:    JSON.stringify({ pulse_rate: val }),
        })
        .then(function(r){})
        .catch(function(){});
    });
    window.addEventListener('beforeunload', function() {
        if (pulseInput.value === '') return;
        try {
            fetch(SAVE_URL, {
                method: 'POST', keepalive: true,
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ pulse_rate: parseInt(pulseInput.value, 10) }),
            });
        } catch(e) {}
    });
});
</script>
@endpush

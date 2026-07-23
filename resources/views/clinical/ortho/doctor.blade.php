@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Ortho - Doctor View')

@push('styles')
    @include('clinical.ortho._styles')
@endpush

@section('content')
@php
    $patientMode = old('patient_mode', 'new');
    $dup         = session('duplicate_patient');
    // Reopen the modal when a submission bounced back, so nothing typed is lost.
    $reopenModal = $errors->any() || $dup;

    $patientPayload = function ($p, ?string $existingCase = null) {
        return [
            'id'            => $p->id,
            'name'          => $p->name,
            'phn'           => $p->phn,
            'nic'           => $p->nic,
            'mobile'        => $p->mobile,
            'gender'        => $p->gender,
            'age'           => $p->computed_age,
            'existing_case' => $existingCase,
        ];
    };

    $dupJson  = $dup ? json_encode($patientPayload($dup, session('duplicate_existing_case'))) : null;
    $prevPat  = old('patient_id') ? \App\Models\Patient::find(old('patient_id')) : null;
    $prevJson = $prevPat ? json_encode($patientPayload($prevPat)) : null;
@endphp

@include('clinical.ortho._register', ['canEdit' => true])

@include('clinical.ortho._mobile_nav', ['active' => 'register', 'showNew' => true])

{{-- ── New Surgery Case Modal ──────────────────────────────────────────────── --}}
<div class="modal fade" id="newCaseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0" style="border-radius:1rem;">
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:2.2rem;height:2.2rem;background:var(--c-light);">
                        <i class="bi bi-clipboard2-plus-fill" style="color:var(--c);"></i>
                    </div>
                    <h6 class="modal-title fw-bold mb-0">New surgery case</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            {{-- novalidate: fields hidden behind the patient-mode toggle must not block submit --}}
            <form method="POST" action="{{ route('clinical.ortho.store', $unitView->id) }}" id="newCaseForm" novalidate>
                @csrf
                <input type="hidden" name="patient_mode" id="patientMode" value="{{ $patientMode }}">
                <input type="hidden" name="patient_id"   id="selectedPatientId" value="{{ old('patient_id') }}">

                <div class="modal-body px-4 py-3">

                    @if($errors->any())
                        <div class="alert alert-danger border-0 py-2 px-3" style="border-radius:.625rem;">
                            <ul class="mb-0 small ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- ── Step 1: the patient ─────────────────────────────── --}}
                    <p class="section-label mb-2">Patient</p>

                    <div class="btn-group btn-group-sm mb-3" role="group">
                        <button type="button" class="btn btn-outline-primary" id="modeExistingBtn">
                            <i class="bi bi-search me-1"></i>Existing patient
                        </button>
                        <button type="button" class="btn btn-outline-primary" id="modeNewBtn">
                            <i class="bi bi-person-plus me-1"></i>New patient
                        </button>
                    </div>

                    {{-- Existing patient: search & pick --}}
                    <div id="existingPane">
                        <div id="patientPicker">
                            <div class="input-group mb-2">
                                <span class="input-group-text border-end-0 bg-white">
                                    <i class="bi bi-search text-muted" style="font-size:.82rem;"></i>
                                </span>
                                <input type="text" id="patientSearchInput" class="form-control border-start-0 ps-1"
                                       placeholder="Search patient by name, NIC, PHN or mobile…" autocomplete="off">
                            </div>
                            <div id="patientResults" class="mb-2"></div>
                        </div>

                        <div id="selectedPatient" class="rounded-2 px-3 py-2 mb-2 d-none align-items-center gap-2"
                             style="background:var(--c-light);border:1px solid var(--c-mid);">
                            <i class="bi bi-person-circle" style="color:var(--c);"></i>
                            <strong id="selectedPatientName" class="small text-dark"></strong>
                            <span id="selectedPatientMeta" class="small text-muted"></span>
                            <button type="button" class="btn btn-sm btn-link ms-auto p-0" id="changePatientBtn">Change</button>
                        </div>

                        <div id="patientError" class="text-danger small mb-2 d-none">
                            Select a patient, or switch to <strong>New patient</strong>.
                        </div>
                    </div>

                    {{-- New patient: same form + duplicate check as the OpenHIMS2 register page --}}
                    <div id="newPane" class="d-none">
                        @include('clinical.ortho._patient_fields', ['patientMode' => $patientMode])
                    </div>

                    <hr class="my-3">

                    {{-- ── Step 2: the surgical fields ─────────────────────── --}}
                    @include('clinical.ortho._form_fields', ['mode' => 'create'])

                </div>

                <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn px-4 fw-semibold" id="saveCaseBtn"
                            style="background:var(--c);color:#fff;">
                        <i class="bi bi-check-circle me-1"></i>Save case
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── Duplicate reg-no warning ────────────────────────────────────────────── --}}
<div class="modal fade" id="dupRegNoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content border-0" style="border-radius:1rem;">
            <div class="modal-body text-center px-4 py-4">
                <i class="bi bi-exclamation-triangle-fill text-warning" style="font-size:2rem;"></i>
                <h6 class="fw-bold mt-2 mb-1">Duplicate number</h6>
                <p class="small text-muted mb-3">
                    The registration number <strong id="dupRegNoValue" class="font-monospace"></strong>
                    is already assigned to another case. Edit it to a unique number before saving.
                </p>
                <button type="button" class="btn btn-primary px-4" data-bs-dismiss="modal">Edit the number</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
    const searchUrl   = "{{ route('clinical.ortho.patient-search', $unitView->id) }}";
    const regNoUrl    = "{{ route('clinical.ortho.reg-no', $unitView->id) }}";
    const dupCheckUrl = "{{ route('clinical.patients.check-duplicate', $unitView->id) }}";
    const IMPLANTS    = @json(\App\Models\SurgeryCase::IMPLANTS);
    const csrfToken   = document.querySelector('meta[name="csrf-token"]').content;

    const modal       = new bootstrap.Modal(document.getElementById('newCaseModal'));
    const dupModal    = new bootstrap.Modal(document.getElementById('dupRegNoModal'));
    const form        = document.getElementById('newCaseForm');
    const modeEl      = document.getElementById('patientMode');
    const patientIdEl = document.getElementById('selectedPatientId');
    const existPane   = document.getElementById('existingPane');
    const newPane     = document.getElementById('newPane');
    const newFields   = document.getElementById('newPatientFields');
    const pickerEl    = document.getElementById('patientPicker');
    const selectedEl  = document.getElementById('selectedPatient');
    const resultsEl   = document.getElementById('patientResults');
    const regNoInput  = document.getElementById('regNoInput');
    const implantSel  = document.getElementById('implantSelect');
    const modeExiBtn  = document.getElementById('modeExistingBtn');
    const modeNewBtn  = document.getElementById('modeNewBtn');

    // ── Patient mode: existing vs new ───────────────────────────────────────
    // The new-patient fieldset is disabled while picking an existing patient,
    // so its inputs are never submitted (and vice-versa for patient_id).

    function setMode(mode) {
        modeEl.value = mode;
        const isNew = mode === 'new';

        newPane.classList.toggle('d-none', !isNew);
        existPane.classList.toggle('d-none', isNew);
        newFields.disabled = !isNew;

        modeNewBtn.classList.toggle('active', isNew);
        modeExiBtn.classList.toggle('active', !isNew);

        if (isNew) {
            patientIdEl.value = '';
            document.getElementById('patientError').classList.add('d-none');
        }
    }

    modeExiBtn.addEventListener('click', () => setMode('existing'));
    modeNewBtn.addEventListener('click', () => setMode('new'));

    document.getElementById('new-case-btn').addEventListener('click', () => {
        modal.show();
        if (!patientIdEl.value) suggestRegNo();
    });

    // ── Existing-patient picker ─────────────────────────────────────────────

    function showPicker() {
        pickerEl.classList.remove('d-none');
        selectedEl.classList.add('d-none');
        selectedEl.classList.remove('d-flex');
        patientIdEl.value = '';
    }

    function selectPatient(p) {
        setMode('existing');
        patientIdEl.value = p.id;
        document.getElementById('selectedPatientName').textContent = p.name;
        document.getElementById('selectedPatientMeta').textContent =
            [p.phn || p.nic || p.mobile, p.age ? p.age + ' yrs' : null, p.gender]
                .filter(Boolean).join(' · ');
        pickerEl.classList.add('d-none');
        selectedEl.classList.remove('d-none');
        selectedEl.classList.add('d-flex');
        document.getElementById('patientError').classList.add('d-none');
    }

    document.getElementById('changePatientBtn').addEventListener('click', showPicker);

    let searchTimer;
    document.getElementById('patientSearchInput').addEventListener('input', function () {
        const q = this.value.trim();
        clearTimeout(searchTimer);
        if (q.length < 2) { resultsEl.innerHTML = ''; return; }

        searchTimer = setTimeout(() => {
            fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(patients => {
                    if (!patients.length) {
                        resultsEl.innerHTML =
                            '<p class="small text-muted mb-0 px-1">No matching patient — use <strong>New patient</strong>.</p>';
                        return;
                    }
                    resultsEl.innerHTML = '';
                    patients.forEach(p => {
                        const row = document.createElement('div');
                        row.className = 'patient-result' + (p.existing_case ? ' disabled' : '');
                        const meta = [p.phn || p.nic || p.mobile, p.age ? p.age + ' yrs' : null, p.gender]
                            .filter(Boolean).join(' · ');
                        row.innerHTML =
                            '<div class="fw-semibold small text-dark">' + p.name + '</div>' +
                            '<div class="text-muted" style="font-size:.75rem;">' + meta +
                            (p.existing_case
                                ? ' <span class="text-danger">· already has case ' + p.existing_case + '</span>'
                                : '') +
                            '</div>';
                        if (!p.existing_case) row.addEventListener('click', () => selectPatient(p));
                        resultsEl.appendChild(row);
                    });
                });
        }, 350);
    });

    // ── New patient: age/DOB and the under-16 guardian switch ───────────────

    const dobEl      = document.getElementById('op-dob');
    const ageEl      = document.getElementById('op-age');
    const ageRow     = document.getElementById('op-age-row');
    const adultSec   = document.getElementById('op-adult-section');
    const guardSec   = document.getElementById('op-guardian-section');

    function calcAge(dob) {
        const today = new Date(), birth = new Date(dob);
        let age = today.getFullYear() - birth.getFullYear();
        const m = today.getMonth() - birth.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
        return age;
    }

    function applyMinorRules(age) {
        const minor = age !== null && age < 16;
        adultSec.style.display = minor ? 'none' : '';
        guardSec.style.display = minor ? '' : 'none';
    }

    dobEl.addEventListener('change', function () {
        if (this.value) {
            const age = calcAge(this.value);
            ageEl.value = age;
            ageRow.style.display = 'none';
            applyMinorRules(age);
        } else {
            ageRow.style.display = '';
            applyMinorRules(parseInt(ageEl.value) || null);
        }
    });
    ageEl.addEventListener('input', function () { applyMinorRules(parseInt(this.value) || null); });

    if (dobEl.value) { ageRow.style.display = 'none'; applyMinorRules(calcAge(dobEl.value)); }
    else if (ageEl.value) { applyMinorRules(parseInt(ageEl.value)); }

    // ── New patient: duplicate check (same endpoint as the register page) ───

    const dupAlert = document.getElementById('op-dup-alert');
    const dupBody  = document.getElementById('op-dup-body');

    function showDuplicate(p) {
        let html = '<strong>Patient already registered</strong><br>' +
            '<span class="me-2"><i class="bi bi-person me-1"></i>' + p.name + '</span>';
        if (p.phn)    html += '<code class="me-2">' + p.phn + '</code>';
        if (p.nic)    html += '<span class="me-2">NIC: ' + p.nic + '</span>';
        if (p.mobile) html += '<span>Mobile: ' + p.mobile + '</span>';

        if (p.existing_case) {
            html += '<div class="mt-2 text-danger fw-medium">' +
                    '<i class="bi bi-exclamation-circle me-1"></i>Already has surgery case ' +
                    p.existing_case + ' in this unit</div>';
        } else {
            html += '<div class="mt-2"><button type="button" class="btn btn-sm btn-warning" id="op-use-btn">' +
                    '<i class="bi bi-check2 me-1"></i>Use this patient for the case</button></div>';
        }

        dupBody.innerHTML = html;
        dupAlert.style.display = '';

        const useBtn = document.getElementById('op-use-btn');
        if (useBtn) {
            useBtn.addEventListener('click', () => {
                dupAlert.style.display = 'none';
                selectPatient(p);   // switches back to existing-patient mode
            });
        }
    }

    function checkDuplicate(field, value) {
        if (!value) return;

        fetch(dupCheckUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(field === 'nic' ? { nic: value } : { mobile: value }),
        })
        .then(r => r.json())
        .then(data => {
            if (!data.found) { dupAlert.style.display = 'none'; return; }
            showDuplicate(data.patient);
        });
    }

    document.getElementById('op-nic').addEventListener('blur', function () {
        checkDuplicate('nic', this.value.trim());
    });
    document.getElementById('op-mobile').addEventListener('blur', function () {
        checkDuplicate('mobile', this.value.trim());
    });

    // ── Reg-no suggestion + implants follow the chosen type ─────────────────

    function currentType() {
        const checked = document.querySelector('input[name="arthroplasty_type"]:checked');
        return checked ? checked.value : 'THR';
    }

    function suggestRegNo() {
        fetch(regNoUrl + '?type=' + currentType(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => { regNoInput.value = data.reg_no; });
    }

    function refreshImplants() {
        const options = IMPLANTS[currentType()] || [];
        const keep    = implantSel.dataset.selected || '';
        implantSel.innerHTML = '<option value="">—</option>';
        options.forEach(o => {
            const opt = document.createElement('option');
            opt.value = o;
            opt.textContent = o;
            if (o === keep) opt.selected = true;
            implantSel.appendChild(opt);
        });
        implantSel.disabled = options.length === 0;
    }

    document.querySelectorAll('input[name="arthroplasty_type"]').forEach(radio => {
        radio.addEventListener('change', () => {
            implantSel.dataset.selected = '';
            suggestRegNo();
            refreshImplants();
        });
    });
    refreshImplants();

    // ── Submit gate: patient chosen (or being created), reg-no still free ───

    let regNoChecked = false;

    form.addEventListener('submit', function (e) {
        if (modeEl.value === 'existing' && !patientIdEl.value) {
            e.preventDefault();
            document.getElementById('patientError').classList.remove('d-none');
            return;
        }

        if (regNoChecked) { regNoChecked = false; return; }   // second pass — let it through

        e.preventDefault();
        const regNo = regNoInput.value.trim();

        fetch(regNoUrl + '?type=' + currentType() + '&reg_no=' + encodeURIComponent(regNo),
              { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                if (data.taken) {
                    document.getElementById('dupRegNoValue').textContent = regNo;
                    dupModal.show();
                    return;
                }
                regNoChecked = true;
                form.requestSubmit();
            })
            .catch(() => { regNoChecked = true; form.requestSubmit(); });
    });

    // ── Referral dates enable with their tick ───────────────────────────────
    document.querySelectorAll('.referral-check').forEach(check => {
        check.addEventListener('change', function () {
            const date = this.closest('.row').querySelector('.referral-date');
            date.disabled = !this.checked;
            if (!this.checked) date.value = '';
        });
    });

    // ── A bounced submission: reopen the modal with everything still filled in
    setMode("{{ $patientMode }}");

    @if($reopenModal)
        modal.show();

        @if($dupJson)
            showDuplicate({!! $dupJson !!});
        @endif

        @if($prevJson)
            selectPatient({!! $prevJson !!});
        @endif
    @endif
})();
</script>
@endpush

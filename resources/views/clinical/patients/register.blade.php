@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Register Patient')

{{--
  GMC patient registration.

  Who the patient is comes from the PT-REG component — that question is the same
  in every unit. Why they are here today does not: the visit category, OPD number
  and admission vitals below are the GMC's own, and a module with a different
  notion of an attendance passes its own fields into the same slot.
--}}

@push('styles')
<style>
    .role-banner {
        background: linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #818cf8 100%);
        border-radius: 1rem; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;
        position: relative; overflow: hidden;
    }
    .role-banner::before {
        content:''; position:absolute; top:-40%; right:-3%;
        width:260px; height:260px; background:rgba(255,255,255,.07); border-radius:50%;
    }
    .role-banner::after {
        content:''; position:absolute; bottom:-50%; right:12%;
        width:160px; height:160px; background:rgba(255,255,255,.05); border-radius:50%;
    }
    .reg-card {
        border-radius:.875rem !important;
        border:1px solid #f1f5f9 !important;
        box-shadow:0 1px 4px rgba(0,0,0,.06), 0 6px 20px rgba(0,0,0,.04) !important;
    }
    .reg-card-header {
        background:#fafbff !important;
        border-bottom:1px solid #ededf5 !important;
        border-radius:.875rem .875rem 0 0 !important;
    }

    /* ── Visit category cards — GMC's own, not the component's ─────────── */
    .cat-btn-wrap { position:relative; }
    .cat-btn-wrap input[type="radio"] { position:absolute; opacity:0; width:0; height:0; }
    .cat-card {
        border:1.5px solid #e2e8f0; border-radius:.625rem; padding:.75rem 1rem;
        cursor:pointer; transition:all .15s; background:#fff;
        display:flex; align-items:center; gap:.75rem;
    }
    .cat-card:hover { border-color:#c7d2fe; background:#eef2ff; }
    .cat-card .cat-icon {
        width:2.25rem; height:2.25rem; border-radius:.5rem;
        display:flex; align-items:center; justify-content:center;
        flex-shrink:0; font-size:1.05rem;
    }
    .cat-card .cat-label { font-size:.85rem; font-weight:600; color:#374151; }
    .cat-card .cat-desc  { font-size:.72rem; color:#6b7280; }

    input[value="opd"]:checked ~ .cat-card            { border-color:#3b82f6; background:#eff6ff; }
    input[value="opd"]:checked ~ .cat-card .cat-icon  { background:#dbeafe; color:#1d4ed8; }
    input[value="opd"]:checked ~ .cat-card .cat-label { color:#1d4ed8; }
    input[value="new_clinic_visit"]:checked ~ .cat-card            { border-color:#16a34a; background:#f0fdf4; }
    input[value="new_clinic_visit"]:checked ~ .cat-card .cat-icon  { background:#dcfce7; color:#15803d; }
    input[value="new_clinic_visit"]:checked ~ .cat-card .cat-label { color:#15803d; }
    input[value="urgent"]:checked ~ .cat-card            { border-color:#ef4444; background:#fef2f2; }
    input[value="urgent"]:checked ~ .cat-card .cat-icon  { background:#fee2e2; color:#dc2626; }
    input[value="urgent"]:checked ~ .cat-card .cat-label { color:#dc2626; }

    .cat-detail-panel {
        border-radius:.625rem; border:1px solid #e2e8f0; background:#fafbff; padding:1rem;
    }
    .section-label {
        font-size:.68rem; font-weight:700; text-transform:uppercase;
        letter-spacing:.08em; color:#4f46e5; margin-bottom:.65rem; display:block;
    }
</style>
@endpush

@section('content')

{{-- ── Role Banner ─────────────────────────────────────────────────────────── --}}
<div class="role-banner">
    <div class="d-flex align-items-center justify-content-between position-relative" style="z-index:1;">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ url()->previous() }}"
               class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-white"
               style="width:2.75rem;height:2.75rem;background:rgba(255,255,255,.18);backdrop-filter:blur(4px);text-decoration:none;">
                <i class="bi bi-arrow-left" style="font-size:1.1rem;"></i>
            </a>
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width:2.75rem;height:2.75rem;background:rgba(255,255,255,.18);backdrop-filter:blur(4px);">
                <i class="bi bi-person-plus-fill" style="font-size:1.2rem;color:white;"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-0 text-white">Register New Patient</h5>
                <p class="mb-0 small text-white" style="opacity:.82;">
                    <i class="bi bi-building me-1"></i>{{ $unitView->unit->name }}
                    <span class="mx-2" style="opacity:.5;">·</span>
                    <i class="bi bi-geo-alt me-1"></i>{{ $unitView->unit->institution->name }}
                </p>
            </div>
        </div>
        <div class="text-end d-none d-sm-block position-relative" style="z-index:1;">
            <div class="small text-white" style="opacity:.75;">{{ now()->format('l') }}</div>
            <div class="fw-bold text-white">{{ now()->format('d M Y') }}</div>
        </div>
    </div>
</div>

{{-- ── Duplicate patient alert (server-side) ────────────────────────────────
     The component catches duplicates on blur; this is the same finding made
     again after submission, when a race or a JS-less browser got past it. --}}
@if(session('duplicate_patient'))
    @php $dup = session('duplicate_patient'); @endphp
    <div class="alert alert-warning border-0 shadow-sm mb-3 rounded-3" id="server-duplicate-alert">
        <div class="d-flex align-items-start gap-3">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-warning mt-1"></i>
            <div class="flex-grow-1">
                <strong>Patient already registered</strong>
                <div class="mt-1 small">
                    <span class="me-3"><i class="bi bi-person me-1"></i>{{ $dup->name }}</span>
                    <span class="me-3"><code>{{ $dup->phn }}</code></span>
                    @if($dup->nic) <span class="me-3">NIC: {{ $dup->nic }}</span> @endif
                    @if($dup->mobile) <span>Mobile: {{ $dup->mobile }}</span> @endif
                </div>
                @if(session('duplicate_already_in_queue'))
                    <div class="mt-2 text-success fw-medium small">
                        <i class="bi bi-check2-circle me-1"></i>Already in today's queue
                    </div>
                @else
                    <form method="POST"
                          action="{{ route('clinical.patients.add-to-queue', [$unitView->id, $dup->id]) }}"
                          class="mt-2">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning">
                            <i class="bi bi-plus-circle me-1"></i>Add to today's queue
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endif

{{-- ── Registration form ────────────────────────────────────────────────────- --}}
<div class="card reg-card">
    <div class="card-header reg-card-header px-4 py-3 d-flex align-items-center gap-2">
        <i class="bi bi-clipboard2-pulse-fill" style="color:#4f46e5;"></i>
        <span class="fw-semibold text-dark">Patient Registration Form</span>
        {{-- Not every registration is an attendance — the pure page exists for
             the ones that are not, and is where other modules send people. --}}
        <a href="{{ route('clinical.patients.new', $unitView->id) }}"
           class="ms-auto small text-decoration-none"
           title="Create the patient record only, with no visit and no queue entry">
            <i class="bi bi-person-vcard me-1"></i>Register without a visit
        </a>
    </div>
    <div class="card-body p-0">
        <x-ohims.patient-registration
            :unit-view="$unitView"
            submit-label="Register & Add to Queue">

                <span class="section-label"><i class="bi bi-clipboard2-check me-1"></i>Visit Category <span class="text-danger">*</span></span>

                <div class="d-flex flex-column gap-2 mb-3">
                    <label class="cat-btn-wrap">
                        <input type="radio" name="category" value="opd"
                               {{ old('category', 'opd') === 'opd' ? 'checked' : '' }} required>
                        <div class="cat-card">
                            <div class="cat-icon" style="background:#dbeafe;color:#1d4ed8;"><i class="bi bi-hospital"></i></div>
                            <div>
                                <div class="cat-label">OPD</div>
                                <div class="cat-desc">Out-patient department visit</div>
                            </div>
                        </div>
                    </label>

                    <label class="cat-btn-wrap">
                        <input type="radio" name="category" value="new_clinic_visit"
                               {{ old('category') === 'new_clinic_visit' ? 'checked' : '' }}>
                        <div class="cat-card">
                            <div class="cat-icon" style="background:#dcfce7;color:#15803d;"><i class="bi bi-person-plus-fill"></i></div>
                            <div>
                                <div class="cat-label">New Clinic Visit</div>
                                <div class="cat-desc">First-time clinic attendance</div>
                            </div>
                        </div>
                    </label>

                    <label class="cat-btn-wrap">
                        <input type="radio" name="category" value="urgent"
                               {{ old('category') === 'urgent' ? 'checked' : '' }}>
                        <div class="cat-card">
                            <div class="cat-icon" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-person-badge-fill"></i></div>
                            <div>
                                <div class="cat-label">Urgent</div>
                                <div class="cat-desc">Priority / emergency referral</div>
                            </div>
                        </div>
                    </label>
                </div>
                @error('category') <div class="text-danger small mb-2">{{ $message }}</div> @enderror

                <div class="cat-detail-panel">
                    <span class="section-label" style="margin-bottom:.5rem;"><i class="bi bi-activity me-1"></i>Clinical Details</span>

                    <div class="row g-2 mb-2">
                        <div class="col-12" id="opd-number-wrap">
                            <label class="form-label form-label-sm mb-1">OPD Number</label>
                            <input type="text" name="opd_number" value="{{ old('opd_number') }}"
                                   class="form-control form-control-sm @error('opd_number') is-invalid @enderror"
                                   placeholder="OPD ticket / reference" maxlength="20">
                            @error('opd_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Height (cm)</label>
                            <input type="number" name="height" value="{{ old('height') }}"
                                   class="form-control form-control-sm @error('height') is-invalid @enderror"
                                   placeholder="e.g. 165" min="1" max="300" step="0.1">
                            @error('height') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Weight (kg)</label>
                            <input type="number" name="weight" value="{{ old('weight') }}"
                                   class="form-control form-control-sm @error('weight') is-invalid @enderror"
                                   placeholder="e.g. 68" min="1" max="500" step="0.1">
                            @error('weight') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="form-label form-label-sm mb-1">Blood Pressure (mmHg)</label>
                        <div class="row g-2 mb-1">
                            <div class="col-sm-6">
                                <input type="number" name="bp_systolic" value="{{ old('bp_systolic') }}"
                                       class="form-control form-control-sm @error('bp_systolic') is-invalid @enderror"
                                       placeholder="Systolic" min="0" max="300">
                                @error('bp_systolic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6">
                                <input type="number" name="bp_diastolic" value="{{ old('bp_diastolic') }}"
                                       class="form-control form-control-sm @error('bp_diastolic') is-invalid @enderror"
                                       placeholder="Diastolic" min="0" max="300">
                                @error('bp_diastolic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="form-text mb-1" style="font-size:.7rem;">Systolic / Diastolic</div>
                        <input type="datetime-local" name="bp_recorded_at" id="bp-recorded-at"
                               value="{{ old('bp_recorded_at') }}"
                               class="form-control form-control-sm @error('bp_recorded_at') is-invalid @enderror">
                        @error('bp_recorded_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text" style="font-size:.7rem;">BP recorded date &amp; time</div>
                    </div>
                </div>

        </x-ohims.patient-registration>
    </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
    // Default the admission BP timestamp to now, but never overwrite an old()
    // re-fill — a failed validation round-trip must keep what was typed.
    const bpRecordedAt = document.getElementById('bp-recorded-at');
    if (bpRecordedAt && !bpRecordedAt.value) {
        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        bpRecordedAt.value = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate()) +
                             'T' + pad(now.getHours()) + ':' + pad(now.getMinutes());
    }
})();
</script>
@endpush

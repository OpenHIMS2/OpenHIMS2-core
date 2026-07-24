@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Register Patient')

{{--
  Pure patient registration — a person, with no attendance.

  This page is the PT-REG component and nothing else: no visit category, no OPD
  number, no admission vitals. Registering someone and admitting them are
  different acts, and only the GMC's OPD desk does both at once.

  Any module may link here:

      route('clinical.patients.new', [$unitView->id])
      route('clinical.patients.new', [$unitView->id, 'return' => request()->path()])

  The record is scoped to this view's unit and institution — that pairing is
  what FHIR calls Patient.managingOrganization — and the patient is then visible
  to every module, because there is one patient table and this is it.
--}}

@push('styles')
<style>
    .reg-hero {
        background: linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #818cf8 100%);
        border-radius: 1rem; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;
        position: relative; overflow: hidden;
    }
    .reg-hero::before {
        content:''; position:absolute; top:-40%; right:-3%;
        width:260px; height:260px; background:rgba(255,255,255,.07); border-radius:50%;
    }
    .reg-hero::after {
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
    .scope-chip {
        background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.28);
        border-radius:.4rem; padding:.2rem .55rem; font-size:.72rem; color:#fff;
        white-space:nowrap;
    }
    .scope-chip .lbl { font-size:.56rem; opacity:.7; text-transform:uppercase;
                       letter-spacing:.05em; display:block; }
    .fhir-note {
        background:#f0f9ff; border:1px solid #bae6fd; border-radius:.625rem;
        padding:.6rem .9rem; font-size:.76rem; color:#075985;
    }
</style>
@endpush

@section('content')

<div class="row justify-content-center">
<div class="col-xl-10">

    {{-- ── Header: who is registering, and into what ────────────────────── --}}
    <div class="reg-hero">
        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap position-relative" style="z-index:1;">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ $returnTo ?? route('clinical.show', $unitView->id) }}"
                   class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-white"
                   style="width:2.75rem;height:2.75rem;background:rgba(255,255,255,.18);backdrop-filter:blur(4px);text-decoration:none;">
                    <i class="bi bi-arrow-left" style="font-size:1.1rem;"></i>
                </a>
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:2.75rem;height:2.75rem;background:rgba(255,255,255,.18);backdrop-filter:blur(4px);">
                    <i class="bi bi-person-vcard-fill" style="font-size:1.2rem;color:white;"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-0 text-white">Register Patient</h5>
                    <p class="mb-0 small text-white" style="opacity:.82;">
                        Demographics only — no visit is created
                    </p>
                </div>
            </div>

            {{-- The scope of the record, stated rather than implied --}}
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="scope-chip">
                    <span class="lbl">Institution</span>{{ $unitView->unit->institution->name }}
                </div>
                <div class="scope-chip">
                    <span class="lbl">Unit</span>{{ $unitView->unit->name }}
                </div>
            </div>
        </div>
    </div>

    {{-- ── Duplicate found on submit ────────────────────────────────────── --}}
    @if(session('duplicate_patient'))
        @php $dup = session('duplicate_patient'); @endphp
        <div class="alert alert-warning border-0 shadow-sm mb-3 rounded-3">
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-exclamation-triangle-fill fs-5 text-warning mt-1"></i>
                <div class="flex-grow-1">
                    <strong>This patient is already registered</strong>
                    <div class="mt-1 small">
                        <span class="me-3"><i class="bi bi-person me-1"></i>{{ $dup->name }}</span>
                        <span class="me-3"><code>{{ $dup->phn }}</code></span>
                        @if($dup->nic) <span class="me-3">NIC: {{ $dup->nic }}</span> @endif
                        @if($dup->mobile) <span>Mobile: {{ $dup->mobile }}</span> @endif
                    </div>
                    <div class="mt-2 d-flex gap-2 flex-wrap">
                        <a href="{{ route('clinical.patients.edit', [$unitView->id, $dup->id]) }}"
                           class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-pencil me-1"></i>Open their record
                        </a>
                        @unless(session('duplicate_already_in_queue'))
                        <form method="POST"
                              action="{{ route('clinical.patients.add-to-queue', [$unitView->id, $dup->id]) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-warning">
                                <i class="bi bi-plus-circle me-1"></i>Add to today's queue
                            </button>
                        </form>
                        @else
                        <span class="align-self-center text-success fw-medium small">
                            <i class="bi bi-check2-circle me-1"></i>Already in today's queue
                        </span>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ── The form ─────────────────────────────────────────────────────── --}}
    <div class="card reg-card">
        <div class="card-header reg-card-header px-4 py-3 d-flex align-items-center gap-2 flex-wrap">
            <i class="bi bi-clipboard2-pulse-fill" style="color:#4f46e5;"></i>
            <span class="fw-semibold text-dark">Patient Registration</span>
            <span class="badge bg-info-subtle text-info border border-info-subtle ms-auto"
                  style="font-size:.65rem;" title="Every field maps to an element of FHIR R4 Patient">
                <i class="bi bi-shield-check me-1"></i>FHIR R4 Patient
            </span>
        </div>

        <div class="card-body p-0">
            <div class="px-4 pt-4">
                <div class="fhir-note">
                    <i class="bi bi-info-circle me-1"></i>
                    This creates the shared registration record only. Every field below is an
                    element of <strong>FHIR R4 Patient</strong> and is exported as one over
                    <code>/fhir/Patient</code>. Coded fields use the published code systems —
                    administrative-gender, HL7&nbsp;v3 MaritalStatus and RoleCode, BCP-47 — so
                    another system reads them without a translation table.
                </div>
            </div>

            <x-ohims.patient-registration
                :unit-view="$unitView"
                :action="route('clinical.patients.register', $unitView->id)"
                :cancel-url="$returnTo ?? route('clinical.show', $unitView->id)"
                submit-label="Register Patient"
                :expanded="true" />
        </div>
    </div>

    {{-- Carried through the round trip so the caller gets their clerk back --}}
    @if($returnTo)
    <script>
    (function () {
        var form = document.querySelector('.ohims-pt-reg form');
        if (!form) return;
        var carry = document.createElement('input');
        carry.type  = 'hidden';
        carry.name  = 'return';
        carry.value = @json(request()->query('return'));
        form.appendChild(carry);
    })();
    </script>
    @endif

</div>
</div>

@endsection

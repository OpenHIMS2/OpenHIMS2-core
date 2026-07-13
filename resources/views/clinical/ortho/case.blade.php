@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Surgery Case')

@push('styles')
    @include('clinical.ortho._styles')
@endpush

@section('content')
@php
    use App\Models\SurgeryCase;

    $patient = $surgeryCase->patient;
    $done    = $surgeryCase->surgery_done;
    $initial = mb_strtoupper(mb_substr($patient->name, 0, 1));
@endphp

{{-- ── Identity ────────────────────────────────────────────────────────────── --}}
<div class="role-banner">
    <div class="d-flex align-items-center justify-content-between position-relative flex-wrap gap-3" style="z-index:1;">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('clinical.show', $unitView->id) }}"
               class="banner-back rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-white"
               title="Back to register" aria-label="Back to register">
                <i class="bi bi-arrow-left" style="font-size:1.1rem;"></i>
            </a>
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 fw-bold text-white"
                 style="width:3rem;height:3rem;background:rgba(255,255,255,.18);font-size:1.25rem;">
                {{ $initial }}
            </div>
            <div>
                <h5 class="fw-bold mb-1 text-white">{{ $patient->name }}</h5>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge bg-white text-dark font-monospace">{{ $surgeryCase->reg_no }}</span>
                    <span class="badge bg-white bg-opacity-25 text-white">{{ $surgeryCase->arthroplasty_type }}</span>
                    <span class="badge bg-white bg-opacity-25 text-white">
                        {{ ucfirst($surgeryCase->side) }} side
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white">
                        {{ SurgeryCase::CATEGORIES[$surgeryCase->surgery_category] }}
                    </span>
                </div>
            </div>
        </div>
        @if($canEdit)
            <a href="{{ route('clinical.ortho.edit', [$unitView->id, $surgeryCase->id]) }}"
               class="btn btn-light btn-sm fw-semibold">
                <i class="bi bi-pencil me-1"></i>Edit case
            </a>
        @endif
    </div>
</div>

{{-- ── Surgery status ──────────────────────────────────────────────────────── --}}
<div class="status-strip {{ $done ? 'status-done' : 'status-pending' }}">
    <div class="d-flex align-items-center gap-3">
        <i class="bi {{ $done ? 'bi-check-circle-fill text-success' : 'bi-hourglass-split text-warning' }}"
           style="font-size:1.5rem;"></i>
        <div>
            <div class="fw-bold">{{ $done ? 'Surgery completed' : 'Surgery pending' }}</div>
            <div class="small text-muted">
                @if($done && $surgeryCase->surgery_date)
                    {{ $surgeryCase->surgery_date->format('M j, Y') }}
                    · {{ $surgeryCase->surgery_date->diffForHumans() }}
                @elseif($done)
                    Date not recorded
                @else
                    Set the operation date to complete this record
                @endif
            </div>
        </div>
    </div>

    @if($canEdit)
        <form method="POST" action="{{ route('clinical.ortho.surgery', [$unitView->id, $surgeryCase->id]) }}"
              class="d-flex align-items-center gap-2">
            @csrf
            @if(!$done)
                <input type="hidden" name="action" value="done">
                <input type="date" name="surgery_date" class="form-control form-control-sm"
                       value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" style="width:auto;">
                <button class="btn btn-sm fw-semibold" style="background:var(--c);color:#fff;">
                    <i class="bi bi-check-circle me-1"></i>Mark surgery done
                </button>
            @else
                <input type="hidden" name="action" value="undo">
                <button class="btn btn-sm btn-outline-secondary"
                        onclick="return confirm('Revert this case to pending?');">
                    Revert to pending
                </button>
            @endif
        </form>
    @endif
</div>

<div class="row g-3">

    {{-- ── Surgical plan ───────────────────────────────────────────────────── --}}
    <div class="col-lg-6">
        <div class="card ortho-card h-100">
            <div class="card-header ortho-card-header px-4 py-3">
                <span class="fw-semibold text-dark"><i class="bi bi-clipboard2-pulse me-2" style="color:var(--c);"></i>Surgical plan</span>
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted fw-normal">{{ $surgeryCase->arthroplasty_type }} No</dt>
                    <dd class="col-7 font-monospace fw-semibold">{{ $surgeryCase->reg_no }}</dd>

                    <dt class="col-5 text-muted fw-normal">Procedure</dt>
                    <dd class="col-7">{{ $surgeryCase->arthroplasty_type }}</dd>

                    <dt class="col-5 text-muted fw-normal">Category</dt>
                    <dd class="col-7">{{ SurgeryCase::CATEGORIES[$surgeryCase->surgery_category] }}</dd>

                    <dt class="col-5 text-muted fw-normal">Side</dt>
                    <dd class="col-7">{{ ucfirst($surgeryCase->side) }}</dd>

                    <dt class="col-5 text-muted fw-normal">Implant</dt>
                    <dd class="col-7 {{ $surgeryCase->implant_detail ? '' : 'text-muted' }}">
                        {{ $surgeryCase->implant_detail ?: 'Not specified' }}
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Indication</dt>
                    <dd class="col-7 {{ $surgeryCase->indication ? '' : 'text-muted' }}">
                        {{ $surgeryCase->indication ?: 'Not recorded' }}
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Unit</dt>
                    <dd class="col-7">{{ $unitView->unit->name }}</dd>
                </dl>
            </div>
        </div>
    </div>

    {{-- ── Patient details (from the shared patient record) ─────────────────── --}}
    <div class="col-lg-6">
        <div class="card ortho-card h-100">
            <div class="card-header ortho-card-header px-4 py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold text-dark"><i class="bi bi-person-vcard me-2" style="color:var(--c);"></i>Patient details</span>
                @if($canEdit)
                    <a href="{{ route('clinical.patients.edit', [$unitView->id, $patient->id]) }}"
                       class="btn btn-sm btn-outline-secondary">Edit patient</a>
                @endif
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted fw-normal">Age</dt>
                    <dd class="col-7">{{ $patient->computed_age ? $patient->computed_age . ' yrs' : '—' }}</dd>

                    <dt class="col-5 text-muted fw-normal">Sex</dt>
                    <dd class="col-7">{{ ucfirst($patient->gender) }}</dd>

                    <dt class="col-5 text-muted fw-normal">Blood group</dt>
                    <dd class="col-7 {{ $surgeryCase->blood_group ? '' : 'text-muted' }}">
                        {{ $surgeryCase->blood_group ?: '—' }}
                    </dd>

                    <dt class="col-5 text-muted fw-normal">PHN / NIC</dt>
                    <dd class="col-7 font-monospace">{{ $patient->phn ?? $patient->nic ?? '—' }}</dd>

                    <dt class="col-5 text-muted fw-normal">Clinic No</dt>
                    <dd class="col-7 {{ $surgeryCase->clinic_no ? '' : 'text-muted' }}">
                        {{ $surgeryCase->clinic_no ?: '—' }}
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Mobile</dt>
                    <dd class="col-7 font-monospace {{ $patient->mobile ? '' : 'text-muted' }}">
                        {{ $patient->mobile ?: '—' }}
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Address</dt>
                    <dd class="col-7 {{ $patient->address ? '' : 'text-muted' }}">{{ $patient->address ?: '—' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    {{-- ── Comorbidities & anticoagulants ───────────────────────────────────── --}}
    <div class="col-lg-6">
        <div class="card ortho-card h-100">
            <div class="card-header ortho-card-header px-4 py-3">
                <span class="fw-semibold text-dark"><i class="bi bi-exclamation-triangle me-2" style="color:var(--c);"></i>Comorbidities &amp; anticoagulants</span>
            </div>
            <div class="card-body">
                <p class="section-label mb-2">Comorbidities</p>
                @if(!empty($surgeryCase->comorbidities) || $surgeryCase->comorbidity_other)
                    <div class="mb-3">
                        @foreach((array) $surgeryCase->comorbidities as $c)
                            <span class="flag">{{ $c }}</span>
                        @endforeach
                        @if($surgeryCase->comorbidity_other)
                            <span class="flag">Other: {{ $surgeryCase->comorbidity_other }}</span>
                        @endif
                    </div>
                @else
                    <p class="small text-muted mb-3">None recorded</p>
                @endif

                <p class="section-label mb-2">Anticoagulants</p>
                @if(!empty($surgeryCase->anticoagulants))
                    <div>
                        @foreach((array) $surgeryCase->anticoagulants as $a)
                            <span class="flag flag-warn">{{ $a }}</span>
                        @endforeach
                    </div>
                @else
                    <p class="small text-muted mb-0">None</p>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Referrals & investigations (doctor AND nurse may tick these) ─────── --}}
    <div class="col-lg-6">
        <div class="card ortho-card h-100">
            <div class="card-header ortho-card-header px-4 py-3">
                <span class="fw-semibold text-dark"><i class="bi bi-check2-square me-2" style="color:var(--c);"></i>Referrals &amp; investigations</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('clinical.ortho.referrals', [$unitView->id, $surgeryCase->id]) }}">
                    @csrf
                    @foreach(SurgeryCase::REFERRALS as $r)
                        @php [$rDone, $rDate] = $surgeryCase->referralState($r); @endphp
                        <div class="ref-item {{ $rDone ? 'is-done' : '' }} row-referral">
                            <span class="ref-mark">
                                <i class="bi {{ $rDone ? 'bi-check-lg' : 'bi-dash' }}"></i>
                            </span>
                            <div class="form-check mb-0 flex-grow-1">
                                <input type="checkbox" class="form-check-input referral-check" id="cref-{{ $loop->index }}"
                                       name="referrals[{{ $r }}][done]" value="1" {{ $rDone ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="cref-{{ $loop->index }}">{{ $r }}</label>
                            </div>
                            <input type="date" class="form-control form-control-sm referral-date" style="width:10rem;"
                                   name="referrals[{{ $r }}][date]" value="{{ $rDate }}"
                                   max="{{ now()->toDateString() }}" {{ $rDone ? '' : 'disabled' }}>
                        </div>
                    @endforeach

                    <div class="text-end mt-3">
                        <button class="btn btn-sm fw-semibold" style="background:var(--c);color:#fff;">
                            <i class="bi bi-save me-1"></i>Save referrals
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<p class="text-muted small mt-3 mb-0">
    Case registered {{ $surgeryCase->created_at->format('M j, Y') }}
    @if($surgeryCase->createdBy) by {{ $surgeryCase->createdBy->name }} @endif
</p>

@endsection

@push('scripts')
<script>
    document.querySelectorAll('.referral-check').forEach(check => {
        check.addEventListener('change', function () {
            const item = this.closest('.row-referral');
            const date = item.querySelector('.referral-date');
            date.disabled = !this.checked;
            if (!this.checked) date.value = '';
            item.classList.toggle('is-done', this.checked);
        });
    });
</script>
@endpush

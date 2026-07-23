@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Surgery Case')

@push('styles')
@include('clinical.ortho._styles')
@endpush

@section('content')
@php
use App\Models\SurgeryCase;

$patient = $surgeryCase->patient;
$done = $surgeryCase->surgery_done;
$initial = mb_strtoupper(mb_substr($patient->name, 0, 1));

/**
* How long ago a referral was done, spelled out in full:
* "1 year 2 months and 4 days". Units that are zero are left out.
*/
$elapsed = function (?string $date): string {
if (!$date) {
return '—';
}

$diff = \Carbon\Carbon::parse($date)->startOfDay()->diff(now()->startOfDay());

$parts = [];
foreach (['y' => 'year', 'm' => 'month', 'd' => 'day'] as $key => $unit) {
if ($diff->$key > 0) {
$parts[] = $diff->$key . ' ' . Str::plural($unit, $diff->$key);
}
}

if (!$parts) {
return 'Today';
}

$last = array_pop($parts);

return ($parts ? implode(' ', $parts) . ' and ' : '') . $last;
};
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
                    @if($surgeryCase->is_priority)
                    <span class="badge bg-danger"><i class="bi bi-exclamation-octagon-fill me-1"></i>Priority</span>
                    @endif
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
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('clinical.ortho.edit', [$unitView->id, $surgeryCase->id]) }}"
                class="btn btn-light btn-sm fw-semibold">
                <i class="bi bi-pencil me-1"></i>Edit case
            </a>
            <button type="button" class="btn btn-danger btn-sm fw-semibold"
                data-bs-toggle="modal" data-bs-target="#deleteCaseModal">
                <i class="bi bi-trash me-1"></i>Delete case
            </button>
        </div>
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
    <div class="d-flex align-items-center gap-2 flex-wrap status-actions">
        @if(!$done)
        <button type="button" class="btn btn-sm fw-semibold" style="background:var(--c);color:#fff;"
            data-bs-toggle="modal" data-bs-target="#surgeryDoneModal">
            <i class="bi bi-check-circle me-1"></i>Mark surgery done
        </button>
        <button type="button" class="btn btn-sm btn-outline-danger fw-semibold"
            data-bs-toggle="modal" data-bs-target="#postponeModal">
            <i class="bi bi-calendar-x me-1"></i>Postpone
        </button>
        @else
        <form method="POST" action="{{ route('clinical.ortho.surgery', [$unitView->id, $surgeryCase->id]) }}"
            class="d-flex align-items-center gap-2">
            @csrf
            <input type="hidden" name="action" value="undo">
            <button class="btn btn-sm btn-outline-secondary"
                onclick="return confirm('Revert this case to pending?');">
                Revert to pending
            </button>
        </form>
        @endif
    </div>
    @endif
</div>

{{-- ── Postponement notice (dated reasons) ─────────────────────────────────── --}}
@if(!empty($surgeryCase->postponements))
<div class="postpone-notice">
    <div class="pn-head">
        <i class="bi bi-calendar-x-fill"></i>
        Surgery postponed
        <span class="pn-count">{{ count($surgeryCase->postponements) }}&times;</span>
    </div>
    <ul class="pn-list">
        @foreach(array_reverse($surgeryCase->postponements, true) as $idx => $pp)
        <li class="pn-item">
            <span class="pn-date">{{ \Carbon\Carbon::parse($pp['date'])->format('M j, Y') }}</span>
            <span class="pn-reason">
                {{ ($pp['reason'] ?? '') === 'Other' ? ($pp['reason_other'] ?: 'Other') : ($pp['reason'] ?? '—') }}
            </span>
            @if(!empty($pp['by']))<span class="pn-by">&middot; {{ $pp['by'] }}</span>@endif
            @if($canEdit)
            <button type="button" class="pn-remove ms-auto" title="Remove this note" aria-label="Remove this note"
                data-bs-toggle="modal" data-bs-target="#removePostponeModal"
                data-action="{{ route('clinical.ortho.postpone.remove', [$unitView->id, $surgeryCase->id, $idx]) }}"
                data-date="{{ \Carbon\Carbon::parse($pp['date'])->format('M j, Y') }}"
                data-reason="{{ ($pp['reason'] ?? '') === 'Other' ? ($pp['reason_other'] ?: 'Other') : ($pp['reason'] ?? '—') }}">
                <i class="bi bi-x-lg"></i>
            </button>
            @endif
        </li>
        @endforeach
    </ul>
</div>
@endif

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

                    <dt class="col-5 text-muted fw-normal">Allergies</dt>
                    <dd class="col-7">
                        @if($patient->allergies->isNotEmpty())
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($patient->allergies as $al)
                            <span class="remark-flag"><i class="bi bi-exclamation-triangle-fill"></i>{{ $al->allergen }}</span>
                            @endforeach
                        </div>
                        @else
                        <span class="text-muted">None known</span>
                        @endif
                    </dd>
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
                        <input type="date" class="form-control form-control-sm referral-date" style="width:9.5rem;"
                            name="referrals[{{ $r }}][date]" value="{{ $rDate }}"
                            max="{{ now()->toDateString() }}" {{ $rDone ? '' : 'disabled' }}>
                        <span class="ref-age">{{ $elapsed($rDate) }}</span>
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

@include('clinical.ortho._mobile_nav', ['active' => 'register', 'showNew' => false])

@if($canEdit && !$done)
{{-- ── Confirm surgery done ────────────────────────────────────────────────── --}}
<div class="modal fade" id="surgeryDoneModal" tabindex="-1" aria-labelledby="surgeryDoneModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ortho-card border-0">
            <form method="POST" action="{{ route('clinical.ortho.surgery', [$unitView->id, $surgeryCase->id]) }}">
                @csrf
                <input type="hidden" name="action" value="done">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="surgeryDoneModalLabel">
                        <span class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:2.5rem;height:2.5rem;background:#dcfce7;color:#16a34a;">
                            <i class="bi bi-check-circle-fill" style="font-size:1.15rem;"></i>
                        </span>
                        Mark surgery done?
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">
                        Confirm that surgery for
                        <span class="badge bg-success-subtle text-success-emphasis font-monospace">{{ $surgeryCase->reg_no }}</span>
                        &mdash; <span class="fw-semibold">{{ $patient->name }}</span> is complete.
                    </p>
                    <label class="form-label small fw-semibold">Operation date</label>
                    <input type="date" name="surgery_date" class="form-control"
                        value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}">
                    <p class="small text-muted mb-0 mt-2">You can revert this to pending later if needed.</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn fw-semibold" style="background:var(--c);color:#fff;">
                        <i class="bi bi-check-circle me-1"></i>Mark surgery done
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── Postpone surgery ────────────────────────────────────────────────────── --}}
<div class="modal fade" id="postponeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ortho-card border-0">
            <form method="POST" action="{{ route('clinical.ortho.postpone', [$unitView->id, $surgeryCase->id]) }}">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <span class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:2.5rem;height:2.5rem;background:#fef3c7;color:#b45309;">
                            <i class="bi bi-calendar-x-fill" style="font-size:1.1rem;"></i>
                        </span>
                        Postpone surgery
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Record why <span class="fw-semibold font-monospace">{{ $surgeryCase->reg_no }}</span>
                        is being postponed. It is added to the case as a dated note.
                    </p>

                    @if($errors->any())
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                    @endif

                    <label class="form-label small fw-semibold">Reason</label>
                    <div class="d-flex flex-column gap-2 mb-3">
                        @foreach(SurgeryCase::POSTPONE_REASONS as $i => $reason)
                        <div class="form-check">
                            <input class="form-check-input postpone-reason" type="radio" name="reason"
                                id="pr-{{ $i }}" value="{{ $reason }}"
                                {{ old('reason') === $reason ? 'checked' : '' }}>
                            <label class="form-check-label" for="pr-{{ $i }}">{{ $reason }}</label>
                        </div>
                        @endforeach
                    </div>

                    <div class="mb-3 {{ old('reason') === 'Other' ? '' : 'd-none' }}" id="otherReasonWrap">
                        <label class="form-label small fw-semibold">Please specify</label>
                        <input type="text" name="reason_other" class="form-control" maxlength="255"
                            value="{{ old('reason_other') }}" placeholder="Describe the reason">
                    </div>

                    <label class="form-label small fw-semibold">Postponed on</label>
                    <input type="date" name="postponed_on" class="form-control"
                        value="{{ old('postponed_on', now()->toDateString()) }}"
                        max="{{ now()->toDateString() }}">
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn fw-semibold" style="background:#d97706;color:#fff;">
                        <i class="bi bi-calendar-x me-1"></i>Postpone surgery
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($canEdit)
{{-- ── Remove postponement note ────────────────────────────────────────────── --}}
{{-- One shared modal; the triggering button hands over the row's action + details. --}}
<div class="modal fade" id="removePostponeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ortho-card border-0">
            <form method="POST" id="removePostponeForm">
                @csrf
                @method('DELETE')
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <span class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:2.5rem;height:2.5rem;background:#fef3c7;color:#b45309;">
                            <i class="bi bi-calendar-x-fill" style="font-size:1.1rem;"></i>
                        </span>
                        Remove postponement note?
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">
                        You are about to remove this postponement note from
                        <span class="fw-semibold font-monospace">{{ $surgeryCase->reg_no }}</span>:
                    </p>
                    <div class="border rounded-3 p-3 bg-light small">
                        <div><span class="text-muted">Date:</span> <span class="fw-semibold" id="rpDate">—</span></div>
                        <div class="mt-1"><span class="text-muted">Reason:</span> <span class="fw-semibold" id="rpReason">—</span></div>
                    </div>
                    <p class="small text-muted mb-0 mt-2">This action cannot be undone.</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-semibold">
                        <i class="bi bi-x-lg me-1"></i>Remove note
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── Delete confirmation ─────────────────────────────────────────────────── --}}
<div class="modal fade" id="deleteCaseModal" tabindex="-1" aria-labelledby="deleteCaseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ortho-card border-0">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="deleteCaseModalLabel">
                    <span class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:2.5rem;height:2.5rem;background:#fee2e2;color:#dc2626;">
                        <i class="bi bi-exclamation-triangle-fill" style="font-size:1.15rem;"></i>
                    </span>
                    Delete this case?
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">
                    You are about to delete
                    <span class="badge bg-danger-subtle text-danger-emphasis font-monospace">{{ $surgeryCase->reg_no }}</span>
                    &mdash; <span class="fw-semibold">{{ $patient->name }}</span>.
                </p>
                <p class="small text-muted mb-0">
                    This removes the surgery case only; the shared patient record is kept.
                    This action cannot be undone.
                </p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" action="{{ route('clinical.ortho.destroy', [$unitView->id, $surgeryCase->id]) }}" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger fw-semibold">
                        <i class="bi bi-trash me-1"></i>Delete case
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
    const plural = (n, word) => n + ' ' + word + (n === 1 ? '' : 's');

    // Mirrors the $elapsed() helper above — same calendar breakdown, so the label
    // shown while picking a date matches the one rendered after saving.
    function refAgeLabel(value) {
        if (!value) return '—';

        const [vy, vm, vd] = value.split('-').map(Number);
        const then = new Date(vy, vm - 1, vd);
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        if (then > today) return '—';

        let years = today.getFullYear() - then.getFullYear();
        let months = today.getMonth() - then.getMonth();
        let days = today.getDate() - then.getDate();

        // Borrow from the month before today's, which is what PHP's date diff does.
        if (days < 0) {
            months--;
            days += new Date(today.getFullYear(), today.getMonth(), 0).getDate();
        }
        if (months < 0) {
            months += 12;
            years--;
        }

        const parts = [];
        if (years) parts.push(plural(years, 'year'));
        if (months) parts.push(plural(months, 'month'));
        if (days) parts.push(plural(days, 'day'));

        if (!parts.length) return 'Today';

        const last = parts.pop();

        return (parts.length ? parts.join(' ') + ' and ' : '') + last;
    }

    function syncRefAge(item) {
        item.querySelector('.ref-age').textContent =
            refAgeLabel(item.querySelector('.referral-date').value);
    }

    document.querySelectorAll('.row-referral').forEach(item => {
        const check = item.querySelector('.referral-check');
        const date = item.querySelector('.referral-date');

        check.addEventListener('change', function() {
            date.disabled = !this.checked;
            if (!this.checked) date.value = '';
            item.classList.toggle('is-done', this.checked);
            syncRefAge(item);
        });

        date.addEventListener('change', () => syncRefAge(item));
    });

    // ── Postpone modal: reveal the free-text box only for "Other" ────────────
    const otherWrap = document.getElementById('otherReasonWrap');
    if (otherWrap) {
        document.querySelectorAll('.postpone-reason').forEach(radio => {
            radio.addEventListener('change', function() {
                otherWrap.classList.toggle('d-none', this.value !== 'Other');
            });
        });
    }

    // Reopen the modal if a postponement bounced back with validation errors.
    @if($errors->hasAny(['reason', 'reason_other', 'postponed_on']))
    const ppModalEl = document.getElementById('postponeModal');
    if (ppModalEl) new bootstrap.Modal(ppModalEl).show();
    @endif

    // ── Remove-postponement modal: carry the clicked row's action + details in ─
    const rpModalEl = document.getElementById('removePostponeModal');
    if (rpModalEl) {
        rpModalEl.addEventListener('show.bs.modal', function (ev) {
            const btn = ev.relatedTarget;
            if (!btn) return;
            document.getElementById('removePostponeForm').action = btn.getAttribute('data-action');
            document.getElementById('rpDate').textContent = btn.getAttribute('data-date') || '—';
            document.getElementById('rpReason').textContent = btn.getAttribute('data-reason') || '—';
        });
    }
</script>
@endpush
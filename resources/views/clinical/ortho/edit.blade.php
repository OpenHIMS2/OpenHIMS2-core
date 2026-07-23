@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Edit Surgery Case')

@push('styles')
    @include('clinical.ortho._styles')
@endpush

@section('content')

<div class="role-banner">
    <div class="d-flex align-items-center gap-3 position-relative" style="z-index:1;">
        <a href="{{ route('clinical.ortho.case', [$unitView->id, $surgeryCase->id]) }}"
           class="banner-back rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-white"
           title="Back to case" aria-label="Back to case">
            <i class="bi bi-arrow-left" style="font-size:1.1rem;"></i>
        </a>
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
             style="width:3rem;height:3rem;background:rgba(255,255,255,.18);">
            <i class="bi bi-pencil-square" style="font-size:1.35rem;color:white;"></i>
        </div>
        <div>
            <h5 class="fw-bold mb-0 text-white">Edit {{ $surgeryCase->reg_no }}</h5>
            <p class="mb-0 small text-white" style="opacity:.82;">{{ $surgeryCase->patient->name }}</p>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card ortho-card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('clinical.ortho.update', [$unitView->id, $surgeryCase->id]) }}">
            @csrf
            @method('PATCH')

            @include('clinical.ortho._form_fields', ['mode' => 'edit'])

            {{-- Allergies — edited here, saved onto the shared patient record --}}
            <div class="row g-3 mt-1">
                <div class="col-12">
                    <p class="section-label mb-2">Allergies</p>
                    <label class="form-label small fw-semibold">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>Known allergies
                    </label>
                    <input type="text" name="allergies" class="form-control"
                           value="{{ old('allergies', $surgeryCase->patient->allergies->pluck('allergen')->implode(', ')) }}"
                           placeholder="e.g. Penicillin, Aspirin" autocomplete="off">
                    <div class="form-text">
                        Separate multiple with commas; clear the box to remove all. Saved on the patient record.
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('clinical.ortho.case', [$unitView->id, $surgeryCase->id]) }}"
                   class="btn btn-outline-secondary">Cancel</a>
                <button class="btn px-4 fw-semibold" style="background:var(--c);color:#fff;">
                    <i class="bi bi-check-circle me-1"></i>Save changes
                </button>
            </div>
        </form>
    </div>
</div>

@include('clinical.ortho._mobile_nav', ['active' => 'register', 'showNew' => false])

@endsection

@push('scripts')
<script>
    document.querySelectorAll('.referral-check').forEach(check => {
        check.addEventListener('change', function () {
            const date = this.closest('.row').querySelector('.referral-date');
            date.disabled = !this.checked;
            if (!this.checked) date.value = '';
        });
    });
</script>
@endpush

@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Edit Surgery Case')

@push('styles')
    @include('clinical.ortho._styles')
@endpush

@section('content')

<a href="{{ route('clinical.ortho.case', [$unitView->id, $surgeryCase->id]) }}" class="btn btn-sm btn-link px-0 mb-2">
    <i class="bi bi-arrow-left me-1"></i>Back to case
</a>

<div class="role-banner">
    <div class="d-flex align-items-center gap-3 position-relative" style="z-index:1;">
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

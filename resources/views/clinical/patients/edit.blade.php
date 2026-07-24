@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Edit Patient')

{{--
  Patient edit page — the same PT-REG component as registration, called with no
  slot, so the personal details run full width. Edit is a demographic
  correction, not a new attendance: a visit category and admission vitals belong
  to the visit that recorded them, and are not editable from here.
--}}

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">

        <div class="d-flex align-items-center gap-2 mb-4">
            <a href="{{ route('clinical.show', $unitView->id) }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-0">Edit Patient</h4>
                <p class="text-muted mb-0 small">
                    {{ $unitView->unit->name }} &bull; {{ $unitView->unit->institution->name }}
                </p>
            </div>
            <div class="ms-auto text-end">
                <code class="text-muted small">{{ $patient->phn ?? '—' }}</code>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <x-ohims.patient-registration
                    :unit-view="$unitView"
                    :patient="$patient"
                    :action="route('clinical.patients.update', [$unitView->id, $patient->id])"
                    method="PATCH" />
            </div>
        </div>

    </div>
</div>
@endsection

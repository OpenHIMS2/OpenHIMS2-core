@extends('layouts.clinical')
@section('title', 'New User')

@section('content')
<div style="max-width:760px; margin:0 auto;">
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="{{ route('unit-admin.users.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h4 class="fw-bold mb-0"><i class="bi bi-person-plus-fill me-2 text-primary"></i>New User</h4>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            @include('unit-admin.users._form')
        </div>
    </div>
</div>
@endsection

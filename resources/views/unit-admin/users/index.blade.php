@extends('layouts.clinical')
@section('title', 'User Management')

@section('content')
<div style="max-width:1140px; margin:0 auto;">

    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-people-fill me-2 text-primary"></i>User Management</h4>
            <p class="text-muted small mb-0">
                Clinical staff in your unit{{ $units->count() === 1 ? '' : 's' }}:
                @forelse($units as $u)
                    <span class="badge bg-light text-dark border me-1">{{ $u->name }}</span>
                @empty
                    <span class="text-muted">none assigned</span>
                @endforelse
            </p>
        </div>
        @if($units->isNotEmpty())
            <a href="{{ route('unit-admin.users.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-person-plus-fill me-1"></i>New user
            </a>
        @endif
    </div>

    @if($units->isEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            No unit is assigned to your account yet. Ask an administrator to assign your unit before managing staff.
        </div>
    @endif

    @if($users->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-people" style="font-size:3rem; opacity:.3;"></i>
                <p class="mt-3 mb-0">No staff in your unit yet.</p>
            </div>
        </div>
    @else

        {{-- ================= Desktop / tablet: table ================= --}}
        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Staff</th>
                                <th>Contact</th>
                                <th>Professional</th>
                                <th>Reg. No.</th>
                                <th>Units</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $u)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            @if($u->profileImageUrl())
                                                <img src="{{ $u->profileImageUrl() }}" alt="{{ $u->name }}"
                                                     class="rounded-circle border flex-shrink-0"
                                                     style="width:40px;height:40px;object-fit:cover;">
                                            @else
                                                <span class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center text-muted flex-shrink-0"
                                                      style="width:40px;height:40px;"><i class="bi bi-person"></i></span>
                                            @endif
                                            <div>
                                                <div class="fw-medium">{{ $u->name }}</div>
                                                <div class="text-muted small">
                                                    @if($u->gender){{ ucfirst($u->gender) }}@endif
                                                    @if($u->dob)
                                                        @if($u->gender) · @endif{{ \Carbon\Carbon::parse($u->dob)->age }} yrs
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small">
                                        <div class="text-truncate" style="max-width:200px;">
                                            <i class="bi bi-envelope text-muted me-1"></i>{{ $u->email }}
                                        </div>
                                        @if($u->phone)
                                            <div class="text-muted"><i class="bi bi-telephone me-1"></i>{{ $u->phone }}</div>
                                        @endif
                                    </td>
                                    <td class="small">
                                        @if($u->specialty)
                                            <div class="fw-medium">{{ $u->specialty }}</div>
                                        @endif
                                        @if($u->qualification)
                                            <div class="text-muted">{{ $u->qualification }}</div>
                                        @endif
                                        @unless($u->specialty || $u->qualification)
                                            <span class="text-muted">—</span>
                                        @endunless
                                    </td>
                                    <td class="small text-muted">{{ $u->registration_no ?: '—' }}</td>
                                    <td>
                                        @foreach($u->units as $unit)
                                            <span class="badge bg-light text-dark border me-1">{{ $unit->name }}</span>
                                        @endforeach
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('unit-admin.users.edit', $u) }}"
                                           class="btn btn-outline-secondary btn-sm py-0 me-1">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('unit-admin.users.destroy', $u) }}" method="POST" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="button"
                                                    class="btn btn-outline-danger btn-sm py-0"
                                                    data-confirm-body="Delete user &quot;{{ $u->name }}&quot;?"
                                                    onclick="confirmDialog({title:'Delete User', body:this.dataset.confirmBody, confirmText:'Delete', confirmClass:'btn-danger', icon:'bi-trash3-fill text-danger'}, () => this.closest('form').submit())">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ================= Mobile: card list ================= --}}
        <div class="d-md-none d-flex flex-column gap-2">
            @foreach($users as $u)
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-start gap-3">
                            @if($u->profileImageUrl())
                                <img src="{{ $u->profileImageUrl() }}" alt="{{ $u->name }}"
                                     class="rounded-circle border flex-shrink-0"
                                     style="width:48px;height:48px;object-fit:cover;">
                            @else
                                <span class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center text-muted flex-shrink-0"
                                      style="width:48px;height:48px;font-size:1.25rem;"><i class="bi bi-person"></i></span>
                            @endif

                            <div class="flex-grow-1 min-width-0">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-width-0">
                                        <div class="fw-semibold text-truncate">{{ $u->name }}</div>
                                        <div class="text-muted small">
                                            @if($u->gender){{ ucfirst($u->gender) }}@endif
                                            @if($u->dob)
                                                @if($u->gender) · @endif{{ \Carbon\Carbon::parse($u->dob)->age }} yrs
                                            @endif
                                            @if(! $u->gender && ! $u->dob)Clinical staff @endif
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <a href="{{ route('unit-admin.users.edit', $u) }}"
                                           class="btn btn-outline-secondary btn-sm px-2">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('unit-admin.users.destroy', $u) }}" method="POST" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="button"
                                                    class="btn btn-outline-danger btn-sm px-2"
                                                    data-confirm-body="Delete user &quot;{{ $u->name }}&quot;?"
                                                    onclick="confirmDialog({title:'Delete User', body:this.dataset.confirmBody, confirmText:'Delete', confirmClass:'btn-danger', icon:'bi-trash3-fill text-danger'}, () => this.closest('form').submit())">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                @if($u->specialty || $u->qualification || $u->registration_no)
                                    <div class="small mt-2">
                                        @if($u->specialty)<span class="fw-medium">{{ $u->specialty }}</span>@endif
                                        @if($u->qualification)<span class="text-muted">@if($u->specialty) · @endif{{ $u->qualification }}</span>@endif
                                        @if($u->registration_no)
                                            <div class="text-muted"><i class="bi bi-hash"></i>{{ $u->registration_no }}</div>
                                        @endif
                                    </div>
                                @endif

                                <div class="small text-muted mt-2 d-flex flex-column gap-1">
                                    <div class="text-truncate">
                                        <i class="bi bi-envelope me-1"></i>{{ $u->email }}
                                    </div>
                                    @if($u->phone)
                                        <div><i class="bi bi-telephone me-1"></i>{{ $u->phone }}</div>
                                    @endif
                                </div>

                                @if($u->units->isNotEmpty())
                                    <div class="mt-2">
                                        @foreach($u->units as $unit)
                                            <span class="badge bg-light text-dark border me-1 mb-1">{{ $unit->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

    @endif
</div>

@push('styles')
<style>
    .min-width-0 { min-width: 0; }
</style>
@endpush
@endsection

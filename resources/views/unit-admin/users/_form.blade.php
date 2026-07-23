{{-- Shared new/edit form for unit-scoped user management. --}}
@php
    $isEdit   = isset($user);
    $action   = $isEdit ? route('unit-admin.users.update', $user) : route('unit-admin.users.store');
    $selUnits = old('unit_ids', $isEdit ? ($userUnitIds ?? []) : []);
    $selViews = old('view_ids', $isEdit ? ($userViewIds ?? []) : []);
@endphp

<form action="{{ $action }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($isEdit) @method('PUT') @endif

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}"
                   class="form-control @error('name') is-invalid @enderror" required>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-medium">Email Address <span class="text-danger">*</span></label>
            <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}"
                   class="form-control @error('email') is-invalid @enderror" required>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-medium">
                Password
                @if($isEdit)
                    <span class="text-muted fw-normal small">(leave blank to keep)</span>
                @else
                    <span class="text-danger">*</span>
                @endif
            </label>
            <input type="password" name="password" class="form-control" minlength="8" {{ $isEdit ? '' : 'required' }}>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-medium">Confirm Password @unless($isEdit)<span class="text-danger">*</span>@endunless</label>
            <input type="password" name="password_confirmation" class="form-control" {{ $isEdit ? '' : 'required' }}>
        </div>
    </div>

    <hr class="my-3">
    <h6 class="fw-bold text-muted small text-uppercase mb-3">Profile Details</h6>
    @include('partials.user-profile-fields', $isEdit ? ['profileUser' => $user] : [])

    <div class="mb-3">
        <label class="form-label fw-medium">Assign units</label>
        <div class="border rounded p-3 bg-light">
            @forelse($units as $u)
                <div class="form-check form-check-inline me-3 mb-1">
                    <input class="form-check-input" type="checkbox" name="unit_ids[]"
                           value="{{ $u->id }}" id="uc_{{ $u->id }}"
                           {{ in_array((string) $u->id, $selUnits) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="uc_{{ $u->id }}">
                        <span class="badge bg-secondary me-1">{{ $u->unitTemplate->code }}</span>{{ $u->name }}
                    </label>
                </div>
            @empty
                <span class="text-muted small">No units available.</span>
            @endforelse
        </div>
    </div>

    <div class="mb-4">
        <label class="form-label fw-medium">Assign views <span class="text-muted fw-normal small">(optional)</span></label>
        <div class="border rounded p-3 bg-light">
            @forelse($views as $v)
                <div class="form-check form-check-inline me-3 mb-1">
                    <input class="form-check-input" type="checkbox" name="view_ids[]"
                           value="{{ $v->id }}" id="vc_{{ $v->id }}"
                           {{ in_array((string) $v->id, $selViews) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="vc_{{ $v->id }}">
                        {{ $v->viewTemplate->name }} <span class="text-muted">({{ $v->unit->name }})</span>
                    </label>
                </div>
            @empty
                <span class="text-muted small">No views configured for your units.</span>
            @endforelse
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check-lg me-1"></i>{{ $isEdit ? 'Update user' : 'Create user' }}
        </button>
        <a href="{{ route('unit-admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>

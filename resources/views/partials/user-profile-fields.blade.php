{{--
    Shared profile fields for the admin and unit-admin "create/edit user" forms.
    Optional $profileUser gives current values when editing.
    The parent <form> MUST carry enctype="multipart/form-data" for the picture.
--}}
@php $pu = $profileUser ?? null; @endphp

<div class="row g-3 mb-3">
    <div class="col-12">
        <label class="form-label fw-medium">Profile Picture</label>
        <div class="d-flex align-items-center gap-3">
            @if($pu && $pu->profileImageUrl())
                <img src="{{ $pu->profileImageUrl() }}" alt="{{ $pu->name }}"
                     class="rounded-circle border" style="width:56px;height:56px;object-fit:cover;">
            @else
                <span class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center text-muted"
                      style="width:56px;height:56px;"><i class="bi bi-person" style="font-size:1.6rem;"></i></span>
            @endif
            <input type="file" name="profile_image" accept="image/*"
                   class="form-control @error('profile_image') is-invalid @enderror">
        </div>
        <div class="form-text">JPG, PNG or WebP, up to 2&nbsp;MB.@if($pu && $pu->profile_image) Leave blank to keep the current picture.@endif</div>
    </div>

    <div class="col-md-4">
        <label class="form-label fw-medium">Age</label>
        <input type="number" name="age" min="0" max="150"
               value="{{ old('age', $pu?->dob ? \Carbon\Carbon::parse($pu->dob)->age : '') }}"
               class="form-control @error('age') is-invalid @enderror" placeholder="e.g. 34">
        <div class="form-text">Stored as an approximate date of birth.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-medium">Gender</label>
        <select name="gender" class="form-select @error('gender') is-invalid @enderror">
            @php $g = old('gender', $pu->gender ?? ''); @endphp
            <option value="" {{ $g === '' ? 'selected' : '' }}>— Select —</option>
            <option value="male"   {{ $g === 'male'   ? 'selected' : '' }}>Male</option>
            <option value="female" {{ $g === 'female' ? 'selected' : '' }}>Female</option>
            <option value="other"  {{ $g === 'other'  ? 'selected' : '' }}>Other</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-medium">Contact Number</label>
        <input type="text" name="phone" value="{{ old('phone', $pu->phone ?? '') }}"
               class="form-control @error('phone') is-invalid @enderror" placeholder="e.g. 077 123 4567">
    </div>

    <div class="col-md-4">
        <label class="form-label fw-medium">Specialty</label>
        <input type="text" name="specialty" value="{{ old('specialty', $pu->specialty ?? '') }}"
               class="form-control @error('specialty') is-invalid @enderror" placeholder="e.g. Cardiology">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-medium">Qualification</label>
        <input type="text" name="qualification" value="{{ old('qualification', $pu->qualification ?? '') }}"
               class="form-control @error('qualification') is-invalid @enderror" placeholder="e.g. MBBS, MD">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-medium">Registration No.</label>
        <input type="text" name="registration_no" value="{{ old('registration_no', $pu->registration_no ?? '') }}"
               class="form-control @error('registration_no') is-invalid @enderror" placeholder="e.g. SLMC 12345">
    </div>
</div>

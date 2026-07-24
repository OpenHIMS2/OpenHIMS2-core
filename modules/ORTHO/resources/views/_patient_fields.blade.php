{{--
    New-patient fields inside the New surgery case modal.
    Mirrors the OpenHIMS2 patient registration form (same fields, same duplicate check),
    minus the queue/visit details, which an ortho case does not use.

    Disabled while the doctor is picking an existing patient, so nothing is submitted.
--}}
<fieldset id="newPatientFields" {{ $patientMode === 'new' ? '' : 'disabled' }}>
    <div class="row g-3">

        <div class="col-12">
            <label class="form-label form-label-sm mb-1">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" value="{{ old('name') }}"
                   class="form-control form-control-sm @error('name') is-invalid @enderror"
                   placeholder="As in identity document">
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-sm-6">
            <label class="form-label form-label-sm mb-1">PHN <span class="text-muted">(optional)</span></label>
            <input type="text" name="phn" value="{{ old('phn') }}"
                   class="form-control form-control-sm @error('phn') is-invalid @enderror"
                   placeholder="Patient Health Number">
            @error('phn') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-sm-6">
            <label class="form-label form-label-sm mb-1">Gender <span class="text-danger">*</span></label>
            <select name="gender" class="form-select form-select-sm @error('gender') is-invalid @enderror">
                <option value="">— Select —</option>
                <option value="male"   {{ old('gender') === 'male'   ? 'selected' : '' }}>Male</option>
                <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                <option value="other"  {{ old('gender') === 'other'  ? 'selected' : '' }}>Other</option>
            </select>
            @error('gender') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-sm-6">
            <label class="form-label form-label-sm mb-1">Date of Birth</label>
            <input type="date" name="dob" id="op-dob" value="{{ old('dob') }}"
                   class="form-control form-control-sm @error('dob') is-invalid @enderror"
                   max="{{ date('Y-m-d', strtotime('-1 day')) }}">
            @error('dob') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text" style="font-size:.7rem;">Leave blank to enter age manually</div>
        </div>

        <div class="col-sm-6" id="op-age-row">
            <label class="form-label form-label-sm mb-1">Age (years) <span class="text-danger">*</span></label>
            <input type="number" name="age" id="op-age" value="{{ old('age') }}"
                   class="form-control form-control-sm @error('age') is-invalid @enderror"
                   min="0" max="150" placeholder="e.g. 64">
            @error('age') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        {{-- Contact & identity (16 and over) --}}
        <div class="col-12" id="op-adult-section">
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label form-label-sm mb-1">NIC Number</label>
                    <input type="text" name="nic" id="op-nic" value="{{ old('nic') }}"
                           class="form-control form-control-sm @error('nic') is-invalid @enderror"
                           placeholder="National Identity Card" autocomplete="off">
                    @error('nic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6">
                    <label class="form-label form-label-sm mb-1">Mobile Number <span class="text-danger">*</span></label>
                    <input type="text" name="mobile" id="op-mobile" value="{{ old('mobile') }}"
                           class="form-control form-control-sm @error('mobile') is-invalid @enderror"
                           placeholder="e.g. 0771234567" autocomplete="off">
                    @error('mobile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        {{-- Guardian details (under 16) --}}
        <div class="col-12" id="op-guardian-section" style="display:none;">
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label form-label-sm mb-1">
                        Guardian Mobile <span class="text-danger">*</span>
                        <span class="badge bg-warning text-dark ms-1" style="font-size:.6rem;">Under 16</span>
                    </label>
                    <input type="text" name="guardian_mobile" value="{{ old('guardian_mobile') }}"
                           class="form-control form-control-sm @error('guardian_mobile') is-invalid @enderror"
                           placeholder="Guardian's mobile">
                    @error('guardian_mobile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6">
                    <label class="form-label form-label-sm mb-1">Guardian NIC <span class="text-muted">(optional)</span></label>
                    <input type="text" name="guardian_nic" value="{{ old('guardian_nic') }}"
                           class="form-control form-control-sm @error('guardian_nic') is-invalid @enderror"
                           placeholder="Guardian's NIC">
                    @error('guardian_nic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <div class="col-12">
            <label class="form-label form-label-sm mb-1">Address <span class="text-danger">*</span></label>
            <textarea name="address" rows="2"
                      class="form-control form-control-sm @error('address') is-invalid @enderror"
                      placeholder="House No., Street, City, District">{{ old('address') }}</textarea>
            @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        {{-- Allergies — stored as patient_allergies rows, surfaced as a red remark on the register --}}
        <div class="col-12">
            <label class="form-label form-label-sm mb-1">
                <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>Allergies
                <span class="text-muted">(optional)</span>
            </label>
            <input type="text" name="allergies" value="{{ old('allergies') }}"
                   class="form-control form-control-sm @error('allergies') is-invalid @enderror"
                   placeholder="e.g. Penicillin, Aspirin" autocomplete="off">
            @error('allergies') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text" style="font-size:.7rem;">Separate multiple allergies with commas. Leave blank if none known.</div>
        </div>

        {{-- Duplicate patient warning (AJAX on NIC/mobile blur, and after a server-side catch) --}}
        <div class="col-12">
            <div id="op-dup-alert" class="alert alert-warning border-0 mb-0"
                 style="display:none;border-radius:.625rem;">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill text-warning mt-1"></i>
                    <div id="op-dup-body" class="flex-grow-1 small"></div>
                </div>
            </div>
        </div>

    </div>
</fieldset>

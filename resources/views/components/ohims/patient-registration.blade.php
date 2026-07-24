{{--
  PT-REG — Patient Registration
  ────────────────────────────────────────────────────────────────────────────
  **Personal details only** — who the patient is, which is the same question in
  every unit. Two things it does that a plain form does not:

    · Age and DOB are alternatives, not both — entering a DOB computes the age
      and hides the field, and an age under 16 swaps the contact block for a
      guardian block with a required guardian mobile.
    · NIC and mobile are checked against existing patients on blur, so a
      duplicate is caught before submission, with an "add to today's queue"
      action instead of a second record.

  What it deliberately does NOT own: visit category, OPD number, admission
  vitals. Those describe an *attendance*, not a person, and every unit template
  asks for them differently — a pharmacy has no visit category, a surgical
  register has no OPD number. Pass them in the slot and they render as a second
  column beside the personal details, inside the same form:

      <x-ohims.patient-registration :unit-view="$unitView">
          ... this unit's visit fields ...
      </x-ohims.patient-registration>

  With no slot the personal details run full width — which is what the edit
  page wants, since correcting a name is not a new attendance.

  Set `embedded` to render the fields with no <form> wrapper — that is how the
  ORTHO module registers a patient from inside its new-case modal.
--}}
@props([
    'unitView',
    'patient'     => null,
    'action'      => null,
    'method'      => 'POST',
    'showActions' => true,
    'embedded'    => false,
    'cancelUrl'   => null,
    'submitLabel' => null,
    'expanded'    => false,
])

@php
    $componentEnabled = app(\App\Services\Components\ComponentRegistry::class)->enabled('PT-REG');

    $formAction = $action ?? route('clinical.patients.store', $unitView->id);
    $cancelHref = $cancelUrl ?? route('clinical.show', $unitView->id);
    $checkUrl   = route('clinical.patients.check-duplicate', $unitView->id);

    /* The component no longer knows whether a queue is involved, so what the
       button promises is the caller's to say. */
    $submitLabel = $submitLabel ?? ($patient ? 'Save Changes' : 'Register');

    /* Coded value sets come from config/patients.php — the same list the FHIR
       mapper reads, so an <option> and the code it exports cannot disagree. */
    $genders               = config('patients.gender', []);
    $maritalStatuses       = config('patients.marital_status', []);
    $guardianRelationships = config('patients.guardian_relationship', []);
    $languages             = config('patients.languages', []);
    $minorAge              = config('patients.guardian_required_below_age', 16);

    /* old() wins over the model, so a failed validation round-trip does not
       silently restore the stored values over what the clerk just typed. */
    $value = fn (string $field, $default = null) => old($field, $patient->{$field} ?? $default);
@endphp

@if($componentEnabled)
@once
@push('styles')
<style>
    .ohims-pt-reg .section-label {
        font-size:.68rem; font-weight:700; text-transform:uppercase;
        letter-spacing:.08em; color:#4f46e5; margin-bottom:.65rem; display:block;
    }
    .ohims-pt-reg .col-divider { border-left:1px solid #ededf5; }
    .ohims-pt-reg .form-control:focus, .ohims-pt-reg .form-select:focus {
        border-color:#4f46e5; box-shadow:0 0 0 .2rem rgba(79,70,229,.15);
    }
    .ohims-pt-reg .btn-submit {
        background:#4f46e5; color:#fff; border:none; border-radius:.5rem;
        font-weight:600; padding:.55rem 1.5rem;
    }
    .ohims-pt-reg .btn-submit:hover { background:#3730a3; color:#fff; }

    .ohims-pt-reg .ohims-pt-more {
        border:1px solid #ededf5; border-radius:.625rem; background:#fafbff; padding:.75rem 1rem;
    }
    .ohims-pt-reg .ohims-pt-more > summary {
        cursor:pointer; font-size:.8rem; font-weight:600; color:#4f46e5;
        list-style:none; user-select:none;
    }
    .ohims-pt-reg .ohims-pt-more > summary::-webkit-details-marker { display:none; }
    .ohims-pt-reg .ohims-pt-more[open] > summary { margin-bottom:.25rem; }
    .ohims-pt-reg .ohims-pt-more[open] > summary .bi-plus-circle::before { content:"\f2e6"; }
</style>
@endpush
@endonce

<div class="ohims-pt-reg" data-component="PT-REG" data-short-code="PT-REG">

@if(! $embedded)
<form method="POST" action="{{ $formAction }}" novalidate>
    @csrf
    @if(strtoupper($method) !== 'POST') @method($method) @endif
@endif

    <div class="row g-0">

        {{-- ── Personal & contact details ──────────────────────────────── --}}
        <div class="{{ $slot->isNotEmpty() ? 'col-lg-6' : 'col-12' }} p-4">

            <span class="section-label"><i class="bi bi-person-vcard me-1"></i>Personal Details</span>

            <div class="row g-3 mb-3">
                <div class="col-12">
                    <label class="form-label form-label-sm mb-1">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ $value('name') }}"
                           class="form-control form-control-sm @error('name') is-invalid @enderror"
                           placeholder="As in identity document" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6">
                    <label class="form-label form-label-sm mb-1">PHN <span class="text-muted">(optional)</span></label>
                    <input type="text" name="phn" value="{{ $value('phn') }}"
                           class="form-control form-control-sm @error('phn') is-invalid @enderror"
                           placeholder="Patient Health Number">
                    @error('phn') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6">
                    <label class="form-label form-label-sm mb-1">Gender <span class="text-danger">*</span></label>
                    <select name="gender" class="form-select form-select-sm @error('gender') is-invalid @enderror" required>
                        <option value="">— Select —</option>
                        @foreach($genders as $code => $label)
                            <option value="{{ $code }}" {{ $value('gender') === $code ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('gender') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text" style="font-size:.7rem;">FHIR administrative-gender</div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label form-label-sm mb-1">Date of Birth</label>
                    <input type="date" name="dob" id="dob-input"
                           value="{{ $value('dob') instanceof \Carbon\Carbon ? $value('dob')->format('Y-m-d') : $value('dob') }}"
                           class="form-control form-control-sm @error('dob') is-invalid @enderror"
                           max="{{ date('Y-m-d', strtotime('-1 day')) }}">
                    @error('dob') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text" style="font-size:.7rem;">Leave blank to enter age manually</div>
                </div>
                <div class="col-sm-6" id="age-row">
                    <label class="form-label form-label-sm mb-1">Age (years)</label>
                    <input type="number" name="age" id="age-input" value="{{ $value('age') }}"
                           class="form-control form-control-sm @error('age') is-invalid @enderror"
                           min="0" max="150" placeholder="e.g. 35">
                    @error('age') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Adults: own contact details --}}
            <div id="adult-section">
                <span class="section-label mt-3"><i class="bi bi-id-card me-1"></i>Contact &amp; Identity</span>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label form-label-sm mb-1">NIC Number</label>
                        <input type="text" name="nic" id="nic-input" value="{{ $value('nic') }}"
                               class="form-control form-control-sm @error('nic') is-invalid @enderror"
                               placeholder="National Identity Card" autocomplete="off">
                        @error('nic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div id="nic-duplicate-info" class="mt-1" style="display:none;"></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label form-label-sm mb-1">Mobile Number</label>
                        <input type="text" name="mobile" id="mobile-input" value="{{ $value('mobile') }}"
                               class="form-control form-control-sm @error('mobile') is-invalid @enderror"
                               placeholder="e.g. 0771234567" autocomplete="off">
                        @error('mobile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div id="mobile-duplicate-info" class="mt-1" style="display:none;"></div>
                    </div>
                </div>
            </div>

            {{-- Under 16: guardian stands in for the patient's own contact --}}
            <div id="guardian-section" style="display:none;">
                <span class="section-label mt-3">
                    <i class="bi bi-people me-1"></i>Guardian Details
                    <span class="badge bg-warning text-dark ms-1" style="font-size:.6rem;font-weight:600;">Under {{ $minorAge }}</span>
                </span>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label form-label-sm mb-1">Guardian Name</label>
                        <input type="text" name="guardian_name" value="{{ $value('guardian_name') }}"
                               class="form-control form-control-sm @error('guardian_name') is-invalid @enderror"
                               placeholder="Guardian's full name">
                        @error('guardian_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label form-label-sm mb-1">Relationship</label>
                        <select name="guardian_relationship"
                                class="form-select form-select-sm @error('guardian_relationship') is-invalid @enderror">
                            <option value="">— Select —</option>
                            @foreach($guardianRelationships as $code => $label)
                                <option value="{{ $code }}" {{ $value('guardian_relationship') === $code ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('guardian_relationship') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label form-label-sm mb-1">Guardian Mobile <span class="text-danger">*</span></label>
                        <input type="text" name="guardian_mobile" id="guardian-mobile-input"
                               value="{{ $value('guardian_mobile') }}"
                               class="form-control form-control-sm @error('guardian_mobile') is-invalid @enderror"
                               placeholder="Guardian's mobile">
                        @error('guardian_mobile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label form-label-sm mb-1">Guardian NIC <span class="text-muted">(optional)</span></label>
                        <input type="text" name="guardian_nic" value="{{ $value('guardian_nic') }}"
                               class="form-control form-control-sm @error('guardian_nic') is-invalid @enderror"
                               placeholder="Guardian's NIC">
                        @error('guardian_nic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <span class="section-label mt-3"><i class="bi bi-house me-1"></i>Address <span class="text-danger">*</span></span>
            <div class="mb-0">
                <textarea name="address" rows="2"
                          class="form-control form-control-sm @error('address') is-invalid @enderror"
                          placeholder="House No., Street, City, District" required>{{ $value('address') }}</textarea>
                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text" style="font-size:.7rem;">
                    Written as the clerk types it. Break it into parts below when they are known.
                </div>
            </div>

            {{-- ── Additional FHIR Patient elements ─────────────────────────
                 Every field here is optional and every one of them has a home
                 in FHIR Patient. Collapsed by default so a busy OPD desk is not
                 slowed down by fields it will leave blank; open it and nothing
                 is lost, which is the opposite trade from not having them. --}}
            <details class="ohims-pt-more mt-3" {{ $expanded ? 'open' : '' }}>
                <summary>
                    <i class="bi bi-plus-circle me-1"></i>Additional details
                    <span class="text-muted fw-normal">(optional)</span>
                </summary>

                <div class="pt-3">

                    <span class="section-label"><i class="bi bi-person me-1"></i>Name Parts
                        <span class="text-muted fw-normal text-lowercase" style="letter-spacing:0;">— HumanName.family / given</span>
                    </span>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Family Name (Surname)</label>
                            <input type="text" name="family_name" value="{{ $value('family_name') }}"
                                   class="form-control form-control-sm @error('family_name') is-invalid @enderror"
                                   placeholder="e.g. Perera">
                            @error('family_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Given Name(s)</label>
                            <input type="text" name="given_name" value="{{ $value('given_name') }}"
                                   class="form-control form-control-sm @error('given_name') is-invalid @enderror"
                                   placeholder="e.g. Nimal Sunil">
                            @error('given_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text" style="font-size:.7rem;">Space-separated; each becomes one given name.</div>
                        </div>
                    </div>

                    <span class="section-label"><i class="bi bi-telephone me-1"></i>Further Contact</span>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Home Phone</label>
                            <input type="text" name="phone_home" value="{{ $value('phone_home') }}"
                                   class="form-control form-control-sm @error('phone_home') is-invalid @enderror"
                                   placeholder="e.g. 0812234567">
                            @error('phone_home') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Email</label>
                            <input type="email" name="email" value="{{ $value('email') }}"
                                   class="form-control form-control-sm @error('email') is-invalid @enderror"
                                   placeholder="name@example.com">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Passport Number</label>
                            <input type="text" name="passport_no" value="{{ $value('passport_no') }}"
                                   class="form-control form-control-sm @error('passport_no') is-invalid @enderror"
                                   placeholder="For a patient with no NIC">
                            @error('passport_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <span class="section-label"><i class="bi bi-geo-alt me-1"></i>Address Parts</span>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">City</label>
                            <input type="text" name="address_city" value="{{ $value('address_city') }}"
                                   class="form-control form-control-sm @error('address_city') is-invalid @enderror"
                                   placeholder="e.g. Akurana">
                            @error('address_city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">District</label>
                            <input type="text" name="address_district" value="{{ $value('address_district') }}"
                                   class="form-control form-control-sm @error('address_district') is-invalid @enderror"
                                   placeholder="e.g. Kandy">
                            @error('address_district') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Postal Code</label>
                            <input type="text" name="address_postal_code" value="{{ $value('address_postal_code') }}"
                                   class="form-control form-control-sm @error('address_postal_code') is-invalid @enderror"
                                   placeholder="e.g. 20850" maxlength="20">
                            @error('address_postal_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Country</label>
                            <input type="text" name="address_country"
                                   value="{{ $value('address_country', config('patients.default_country')) }}"
                                   class="form-control form-control-sm @error('address_country') is-invalid @enderror"
                                   placeholder="LK" maxlength="2" style="text-transform:uppercase;">
                            @error('address_country') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text" style="font-size:.7rem;">ISO 3166-1 alpha-2.</div>
                        </div>
                    </div>

                    <span class="section-label"><i class="bi bi-translate me-1"></i>Social</span>
                    <div class="row g-3 mb-0">
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Marital Status</label>
                            <select name="marital_status"
                                    class="form-select form-select-sm @error('marital_status') is-invalid @enderror">
                                <option value="">— Not recorded —</option>
                                @foreach($maritalStatuses as $code => $label)
                                    <option value="{{ $code }}" {{ $value('marital_status') === $code ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('marital_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text" style="font-size:.7rem;">HL7 v3 MaritalStatus.</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label form-label-sm mb-1">Preferred Language</label>
                            <select name="preferred_language"
                                    class="form-select form-select-sm @error('preferred_language') is-invalid @enderror">
                                <option value="">— Not recorded —</option>
                                @foreach($languages as $code => $label)
                                    <option value="{{ $code }}" {{ $value('preferred_language') === $code ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('preferred_language') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text" style="font-size:.7rem;">BCP-47.</div>
                        </div>
                    </div>

                </div>
            </details>

            {{-- Duplicate hit — belongs beside the NIC and mobile that found it --}}
            <div id="ajax-duplicate-alert" class="alert alert-warning border-0 mt-3"
                 style="display:none;border-radius:.625rem !important;">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill text-warning mt-1"></i>
                    <div id="ajax-duplicate-body" class="flex-grow-1 small"></div>
                </div>
            </div>

        </div>

        {{-- ── The calling unit's own fields ───────────────────────────── --}}
        @if($slot->isNotEmpty())
        <div class="col-lg-6 p-4 col-divider">
            {{ $slot }}
        </div>
        @endif

        @if($showActions)
        <div class="col-12 px-4 pb-4">
            <div class="d-flex gap-2 justify-content-end">
                <a href="{{ $cancelHref }}" class="btn btn-sm btn-outline-secondary px-3">Cancel</a>
                <button type="submit" class="btn btn-submit btn-sm" id="submit-btn">
                    <i class="bi bi-person-plus-fill me-1"></i>{{ $submitLabel }}
                </button>
            </div>
        </div>
        @endif

    </div>

@if(! $embedded)
</form>
@endif

</div>

@push('scripts')
<script>
(function () {
    const MINOR_AGE = @json($minorAge);
    const checkUrl  = @json($checkUrl);
    const addBase   = @json(url('/clinical/' . $unitView->id . '/add-to-queue'));
    const showUrl   = @json(route('clinical.show', $unitView->id));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    // ── Age / DOB ────────────────────────────────────────────────────────
    const dobInput        = document.getElementById('dob-input');
    const ageInput        = document.getElementById('age-input');
    const ageRow          = document.getElementById('age-row');
    const adultSection    = document.getElementById('adult-section');
    const guardianSection = document.getElementById('guardian-section');
    const guardianMobile  = document.getElementById('guardian-mobile-input');

    if (!dobInput || !ageInput) return;

    function calcAge(dob) {
        const today = new Date(), birth = new Date(dob);
        let age = today.getFullYear() - birth.getFullYear();
        const m = today.getMonth() - birth.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
        return age;
    }

    // Under 16 the guardian's contact replaces the patient's own — a child
    // has no NIC and the mobile on file must reach someone answerable.
    function checkIfMinor(age) {
        if (!adultSection || !guardianSection) return;
        if (age !== null && age < MINOR_AGE) {
            adultSection.style.display    = 'none';
            guardianSection.style.display = '';
            if (guardianMobile) guardianMobile.required = true;
        } else {
            adultSection.style.display    = '';
            guardianSection.style.display = 'none';
            if (guardianMobile) guardianMobile.required = false;
        }
    }

    dobInput.addEventListener('change', function () {
        if (this.value) {
            const age = calcAge(this.value);
            ageInput.value = age;
            ageRow.style.display = 'none';
            checkIfMinor(age);
        } else {
            ageRow.style.display = '';
            checkIfMinor(parseInt(ageInput.value) || null);
        }
    });

    ageInput.addEventListener('input', function () {
        checkIfMinor(parseInt(this.value) || null);
    });

    if (dobInput.value) {
        ageRow.style.display = 'none';
        checkIfMinor(calcAge(dobInput.value));
    } else if (ageInput.value) {
        checkIfMinor(parseInt(ageInput.value));
    }

    // ── Duplicate detection ──────────────────────────────────────────────
    const alertEl = document.getElementById('ajax-duplicate-alert');
    const bodyEl  = document.getElementById('ajax-duplicate-body');

    function checkDuplicate(field, value) {
        if (!value || !alertEl) return;
        const body = field === 'nic' ? { nic: value } : { mobile: value };

        fetch(checkUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        })
        .then(r => r.json())
        .then(data => {
            if (!data.found) { alertEl.style.display = 'none'; return; }

            const p = data.patient;
            let html = `<strong>Patient already registered</strong><br>
                <span class="me-2"><i class="bi bi-person me-1"></i>${p.name}</span>
                <code>${p.phn}</code>`;
            if (p.nic)    html += `<span class="ms-2">NIC: ${p.nic}</span>`;
            if (p.mobile) html += `<span class="ms-2">Mobile: ${p.mobile}</span>`;

            if (data.already_in_queue) {
                html += `<div class="mt-2 text-success fw-medium">
                    <i class="bi bi-check2-circle me-1"></i>Already in today's queue</div>`;
            } else {
                html += `<div class="mt-2">
                    <button type="button" class="btn btn-sm btn-warning" id="ajax-add-btn"
                        data-patient-id="${p.id}">
                        <i class="bi bi-plus-circle me-1"></i>Add to today's queue
                    </button></div>`;
            }

            bodyEl.innerHTML     = html;
            alertEl.style.display = '';

            const addBtn = document.getElementById('ajax-add-btn');
            if (addBtn) {
                addBtn.addEventListener('click', function () {
                    addBtn.disabled = true;
                    fetch(addBase + '/' + this.dataset.patientId, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    })
                    .then(r => { window.location.href = r.redirected ? r.url : showUrl; });
                });
            }
        });
    }

    const nicInput    = document.getElementById('nic-input');
    const mobileInput = document.getElementById('mobile-input');
    if (nicInput)    nicInput.addEventListener('blur', function () { checkDuplicate('nic', this.value.trim()); });
    if (mobileInput) mobileInput.addEventListener('blur', function () { checkDuplicate('mobile', this.value.trim()); });
})();
</script>
@endpush
@endif

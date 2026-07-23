{{--
    Shared surgical fields — used by the new-case modal (doctor page) and the edit page.
    Expects: $mode ('create'|'edit') and, when editing, $surgeryCase.
--}}
@php
    use App\Models\SurgeryCase;

    $case       = $mode === 'edit' ? $surgeryCase : null;
    $type       = old('arthroplasty_type', $case->arthroplasty_type ?? 'THR');
    $comorbs    = old('comorbidities',  $case->comorbidities  ?? []);
    $anticoags  = old('anticoagulants', $case->anticoagulants ?? []);
    $isPriority = (bool) old('is_priority', $case->is_priority ?? false);
@endphp

<div class="row g-3">

    {{-- ── Procedure ─────────────────────────────────────────────────────── --}}
    <div class="col-12">
        <p class="section-label mb-2">Procedure</p>
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold">Arthroplasty type</label>
        @if($mode === 'edit')
            <input type="text" class="form-control" value="{{ $type }}" disabled>
            <div class="form-text">Type is permanent once the case is registered.</div>
        @else
            <div class="btn-group w-100" role="group">
                @foreach(SurgeryCase::TYPES as $t)
                    <input type="radio" class="btn-check" name="arthroplasty_type" id="type-{{ $t }}"
                           value="{{ $t }}" {{ $type === $t ? 'checked' : '' }} required>
                    <label class="btn btn-outline-primary" for="type-{{ $t }}">{{ $t }}</label>
                @endforeach
            </div>
        @endif
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="regNoInput">Registration number</label>
        @if($mode === 'edit')
            <input type="text" class="form-control font-monospace" value="{{ $case->reg_no }}" disabled>
            <div class="form-text">Number is permanent once the case is registered.</div>
        @else
            <input type="text" class="form-control font-monospace" id="regNoInput" name="reg_no"
                   value="{{ old('reg_no') }}" placeholder="TKR/001/2026" maxlength="30">
            <div class="form-text" id="regNoHint">Suggested automatically — edit only if a special number is needed.</div>
        @endif
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold">Category</label>
        <select name="surgery_category" class="form-select" required>
            @foreach(SurgeryCase::CATEGORIES as $value => $label)
                <option value="{{ $value }}"
                    {{ old('surgery_category', $case->surgery_category ?? 'new') === $value ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold">Priority</label>
        <div class="btn-group w-100" role="group" aria-label="Case priority">
            <input type="radio" class="btn-check" name="is_priority" id="pri-routine" value="0" {{ $isPriority ? '' : 'checked' }}>
            <label class="btn btn-outline-secondary" for="pri-routine"><i class="bi bi-dash-circle me-1"></i>Routine</label>
            <input type="radio" class="btn-check" name="is_priority" id="pri-priority" value="1" {{ $isPriority ? 'checked' : '' }}>
            <label class="btn btn-outline-danger" for="pri-priority"><i class="bi bi-exclamation-octagon-fill me-1"></i>Priority</label>
        </div>
    </div>

    <div class="col-sm-3">
        <label class="form-label small fw-semibold">Side</label>
        <select name="side" class="form-select" required>
            <option value="">—</option>
            @foreach(['left' => 'Left', 'right' => 'Right'] as $value => $label)
                <option value="{{ $value }}"
                    {{ old('side', $case->side ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-sm-3">
        <label class="form-label small fw-semibold">Implant</label>
        <select name="implant_detail" class="form-select" id="implantSelect"
                data-selected="{{ old('implant_detail', $case->implant_detail ?? '') }}">
            <option value="">—</option>
            @foreach(SurgeryCase::implantsFor($type) as $implant)
                <option value="{{ $implant }}"
                    {{ old('implant_detail', $case->implant_detail ?? '') === $implant ? 'selected' : '' }}>
                    {{ $implant }}
                </option>
            @endforeach
        </select>
    </div>

    @php
        // Indication is stored as one string. A value in the list selects itself;
        // anything else (legacy free text) reconstructs as "Other" + that text.
        $indValue  = old('indication', $case->indication ?? '');
        $indKnown  = $indValue !== '' && $indValue !== 'Other' && in_array($indValue, SurgeryCase::INDICATIONS, true);
        $indSelect = $indValue === '' ? '' : ($indKnown ? $indValue : 'Other');
        $indOther  = old('indication_other', ($indKnown || $indValue === '') ? '' : $indValue);
    @endphp

    <div class="col-12">
        <label class="form-label small fw-semibold">Indication for surgery</label>
        <select name="indication" id="indicationSelect" class="form-select">
            <option value="">— Select —</option>
            @foreach(SurgeryCase::INDICATIONS as $ind)
                <option value="{{ $ind }}" {{ $indSelect === $ind ? 'selected' : '' }}>{{ $ind }}</option>
            @endforeach
        </select>
        <input type="text" name="indication_other" id="indicationOther" maxlength="255"
               class="form-control mt-2 {{ $indSelect === 'Other' ? '' : 'd-none' }}"
               placeholder="Specify the indication" value="{{ $indOther }}">
    </div>@push('scripts')
<script>
(function () {
    var sel = document.getElementById('indicationSelect');
    var other = document.getElementById('indicationOther');
    if (!sel || !other) return;
    function sync() {
        var isOther = sel.value === 'Other';
        other.classList.toggle('d-none', !isOther);
        if (!isOther) other.value = '';
    }
    sel.addEventListener('change', sync);
})();
</script>
@endpush

    {{-- ── Clinical ──────────────────────────────────────────────────────── --}}
    <div class="col-12 mt-4">
        <p class="section-label mb-2">Clinical</p>
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold">Clinic number @if($mode === 'create')<span class="text-danger">*</span>@endif</label>
        <input type="text" name="clinic_no" class="form-control" maxlength="50"
               value="{{ old('clinic_no', $case->clinic_no ?? '') }}">
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold">Blood group</label>
        <select name="blood_group" class="form-select">
            <option value="">—</option>
            @foreach(SurgeryCase::BLOOD_GROUPS as $bg)
                <option value="{{ $bg }}"
                    {{ old('blood_group', $case->blood_group ?? '') === $bg ? 'selected' : '' }}>{{ $bg }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-12">
        <label class="form-label small fw-semibold">Comorbidities</label>
        <div class="d-flex flex-wrap gap-2">
            @foreach(SurgeryCase::COMORBIDITIES as $c)
                <input type="checkbox" class="btn-check" name="comorbidities[]" id="cm-{{ $loop->index }}"
                       value="{{ $c }}" {{ in_array($c, (array) $comorbs, true) ? 'checked' : '' }}>
                <label class="btn btn-sm btn-outline-secondary" for="cm-{{ $loop->index }}">{{ $c }}</label>
            @endforeach
        </div>
        <input type="text" name="comorbidity_other" class="form-control mt-2" maxlength="255"
               placeholder="Other comorbidity (free text)"
               value="{{ old('comorbidity_other', $case->comorbidity_other ?? '') }}">
    </div>

    <div class="col-12">
        <label class="form-label small fw-semibold">Anticoagulants</label>
        <div class="d-flex flex-wrap gap-2">
            @foreach(SurgeryCase::ANTICOAGULANTS as $a)
                <input type="checkbox" class="btn-check" name="anticoagulants[]" id="ac-{{ $loop->index }}"
                       value="{{ $a }}" {{ in_array($a, (array) $anticoags, true) ? 'checked' : '' }}>
                <label class="btn btn-sm btn-outline-warning" for="ac-{{ $loop->index }}">{{ $a }}</label>
            @endforeach
        </div>
    </div>

    {{-- ── Referrals ─────────────────────────────────────────────────────── --}}
    <div class="col-12 mt-4">
        <p class="section-label mb-2">Referrals &amp; investigations</p>
    </div>

    <div class="col-12">
        @foreach(SurgeryCase::REFERRALS as $r)
            @php
                [$rDone, $rDate] = $case ? $case->referralState($r) : [false, null];
                $rDone = (bool) old("referrals.$r.done", $rDone);
                $rDate = old("referrals.$r.date", $rDate);
            @endphp
            <div class="row g-2 align-items-center mb-2">
                <div class="col-sm-6">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input referral-check" id="ref-{{ $loop->index }}"
                               name="referrals[{{ $r }}][done]" value="1" {{ $rDone ? 'checked' : '' }}>
                        <label class="form-check-label small" for="ref-{{ $loop->index }}">{{ $r }}</label>
                    </div>
                </div>
                <div class="col-sm-6">
                    <input type="date" class="form-control form-control-sm referral-date"
                           name="referrals[{{ $r }}][date]" value="{{ $rDate }}"
                           max="{{ now()->toDateString() }}" {{ $rDone ? '' : 'disabled' }}>
                </div>
            </div>
        @endforeach
    </div>

</div>

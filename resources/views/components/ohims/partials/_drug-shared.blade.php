{{--
  Shared by DRG-CLINIC and DRG-MGMT.

  Both drug components need the duration-group helpers and the allergy warning
  modal, and a page may render both. @once inside a shared partial keys off this
  file, so including it twice still emits one copy — which is what stops the
  modal id from being duplicated.
--}}
@include('components.ohims.partials._chips')
@once
{{-- Duration group: a qty input + unit select writing one "30 days" hidden field --}}
<script>
function parseDuration(str) {
    const m = String(str || '').match(/^(\d+)\s*(days?|weeks?|months?)$/i);
    if (m) {
        const raw  = m[2].toLowerCase();
        const unit = raw.startsWith('month') ? 'months' : raw.startsWith('week') ? 'weeks' : 'days';
        return { qty: m[1], unit };
    }
    return { qty: '30', unit: 'days' };
}
function setDurationGroup(groupEl, str) {
    if (!groupEl) return;
    const p = parseDuration(str);
    groupEl.querySelector('.dur-qty').value               = p.qty;
    groupEl.querySelector('.dur-unit').value              = p.unit;
    groupEl.querySelector('input[name="duration"]').value = p.qty + ' ' + p.unit;
}
function wireDurationGroup(groupEl) {
    if (!groupEl) return;
    const qty    = groupEl.querySelector('.dur-qty');
    const unit   = groupEl.querySelector('.dur-unit');
    const hidden = groupEl.querySelector('input[name="duration"]');
    function sync() { hidden.value = qty.value + ' ' + unit.value; }
    qty.addEventListener('input',   sync);
    unit.addEventListener('change', sync);
}
</script>

{{-- Allergy warning — raised when a prescribed drug matches a recorded allergen --}}
<div class="modal fade" id="allergyWarningModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white border-0">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Allergy Warning
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">
                    <strong id="allergy-warning-drug-name" class="text-danger"></strong>
                    is listed as an allergen for this patient.
                </p>
                <p class="mb-0 text-muted small">Are you sure you want to add this medication?</p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-danger" id="allergy-warning-confirm">
                    <i class="bi bi-exclamation-circle me-1"></i>Add Anyway
                </button>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Drug autofill from the RxNorm-coded defaults list */
    @keyframes ai-fill { 0%{background:#dcfce7} 100%{background:transparent} }
    .ai-filled { animation: ai-fill 1.4s ease-out forwards; }
    .ai-badge { font-size:.65rem; vertical-align:middle; }
    .drug-name-wrap { position:relative; }
    .drug-ai-spinner { position:absolute; right:.5rem; top:50%; transform:translateY(-50%);
                       display:none; color:#16a34a; font-size:.8rem; }
    /* Rows copied across from the clinic chart, so they read as not newly authored */
    .clinic-loaded-row { background-color:#fef9c3 !important; }
    .clinic-loaded-row td { color:#713f12; }
    .clinic-loaded-badge { font-size:.6rem; vertical-align:middle; background:#fde68a;
                           color:#92400e; border:1px solid #fbbf24; border-radius:.25rem;
                           padding:.1rem .3rem; margin-left:.3rem; font-weight:600; }
</style>
@endpush
@endonce

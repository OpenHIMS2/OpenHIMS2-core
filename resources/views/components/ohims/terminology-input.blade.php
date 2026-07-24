{{--
  TERM-BOX — Terminology Input
  ────────────────────────────────────────────────────────────────────────────
  A tag input bound to one terminology category. Type-ahead searches that box,
  free text is accepted when nothing matches, and the tag list auto-saves into
  the visit-note field named by `field`.

  Optional second input (`pairWith`) joins two values into one tag — the shape
  every history box in the GMC core uses: "Fever x 5 days", "Diabetes for 5
  years", "Appendicectomy on 2015". `connector` is what the clinician reads
  between the inputs; `join` is the word stored in the tag.

  Every call site must pass a unique `code` — it is what the usage table lists,
  and it is what the DOM ids are derived from.
--}}
@props([
    'code',
    'label',
    'category',
    'field',
    'initial'         => [],
    'saveUrl'         => null,
    'storageKey'      => null,
    'pairWith'        => null,
    'pairCategory'    => null,
    'connector'       => '×',
    'join'            => 'x',
    'placeholder'     => 'Type and press Enter…',
    'pairPlaceholder' => null,
    'disabled'        => false,
    'sectionClass'    => 'history-section',
    'tagsClass'       => 'history-tags',
])

@php
    $componentEnabled = app(\App\Services\Components\ComponentRegistry::class)->enabled('TERM-BOX');
    $uid              = \Illuminate\Support\Str::slug($code) ?: \Illuminate\Support\Str::slug($field);
    $initialJson      = json_encode(array_values((array) $initial));
@endphp

@if($componentEnabled)
@include('components.ohims.partials._chips')
@once
@push('styles')
<style>
    .ohims-term-box + .ohims-term-box { border-top:1px solid #e2e8f0; padding-top:1rem; margin-top:1rem; }
    .ohims-term-box .section-label { font-size:.75rem; font-weight:600; text-transform:uppercase;
                                     letter-spacing:.05em; color:#64748b; margin-bottom:.5rem; }
</style>
@endpush
@endonce

<div class="ohims-term-box {{ $sectionClass }}"
     id="sec-{{ $field }}"
     data-component="TERM-BOX"
     data-short-code="{{ $code }}"
     data-section-key="{{ $field }}"
     data-category="{{ $category }}">

    <div class="section-label">{{ $label }}</div>

    @unless($disabled)
        @if($pairWith)
            {{-- Paired input: primary value, connector word, qualifier --}}
            <div class="row g-2 mb-2 align-items-center">
                <div class="col-sm-5">
                    <div class="tag-input-wrap">
                        <input type="text" id="tb-{{ $uid }}-main" class="form-control form-control-sm"
                               placeholder="{{ $placeholder }}" autocomplete="off">
                        <div class="tag-dropdown" id="tb-{{ $uid }}-main-dd"></div>
                    </div>
                </div>
                <div class="col-auto px-1">
                    <span class="text-muted small fw-semibold">{{ $connector }}</span>
                </div>
                <div class="col-sm-3">
                    <div class="tag-input-wrap">
                        <input type="text" id="tb-{{ $uid }}-pair" class="form-control form-control-sm"
                               placeholder="{{ $pairPlaceholder ?? 'e.g. 5 days' }}" autocomplete="off">
                        @if($pairCategory)
                            <div class="tag-dropdown" id="tb-{{ $uid }}-pair-dd"></div>
                        @endif
                    </div>
                </div>
                <div class="col-auto">
                    <button type="button" id="tb-{{ $uid }}-add" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        @else
            {{-- Single input: Enter or dropdown selection commits the tag --}}
            <div class="tag-input-wrap mb-2">
                <input type="text" id="tb-{{ $uid }}-main" class="form-control form-control-sm"
                       data-category="{{ $category }}"
                       placeholder="{{ $placeholder }}" autocomplete="off">
                <div class="tag-dropdown" id="tb-{{ $uid }}-main-dd"></div>
            </div>
        @endif
    @endunless

    <div class="tags-container {{ $tagsClass }}"
         id="tb-{{ $uid }}-tags"
         data-initial='{!! $initialJson !!}'></div>

    @if($slot->isNotEmpty())
        {{ $slot }}
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var CSRF      = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var SAVE_URL  = @json($saveUrl);
    var TERM_URL  = @json(route('terminology.search'));
    var FIELD     = @json($field);
    var CATEGORY  = @json($category);
    var PAIR_CAT  = @json($pairCategory);
    var JOIN      = @json($join);
    var IS_PAIRED = @json((bool) $pairWith);
    var LS_KEY    = @json($storageKey ? 'phims_' . $storageKey . '_' . $field : null);

    var mainInput = document.getElementById('tb-{{ $uid }}-main');
    var pairInput = document.getElementById('tb-{{ $uid }}-pair');
    var addBtn    = document.getElementById('tb-{{ $uid }}-add');
    var tagsEl    = document.getElementById('tb-{{ $uid }}-tags');
    var mainDd    = document.getElementById('tb-{{ $uid }}-main-dd');
    var pairDd    = document.getElementById('tb-{{ $uid }}-pair-dd');

    if (!tagsEl) return;

    var tags = [];

    // localStorage wins over the server value: it holds edits made since the
    // page was rendered, which a mid-visit reload must not throw away.
    var initial = [];
    var stored  = null;
    if (LS_KEY) { try { stored = localStorage.getItem(LS_KEY); } catch (e) {} }
    if (stored !== null) {
        try { initial = JSON.parse(stored); } catch (e) { initial = []; }
    } else {
        try { initial = JSON.parse(tagsEl.dataset.initial || '[]'); } catch (e) { initial = []; }
    }
    initial.forEach(function (t) { tags.push(t); renderPill(t); });
    saveLocal();

    // The End Visit handler collects every box's tags through this registry.
    window.__sectionTags = window.__sectionTags || {};
    window.__sectionTags[FIELD] = function () { return tags.slice(); };

    function escH(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function renderPill(text) {
        var pill = document.createElement('span');
        pill.className = 'tag-pill';
        pill.innerHTML = escH(text) + ' <span class="remove-tag" style="cursor:pointer;">&times;</span>';
        var remove = pill.querySelector('.remove-tag');
        if (remove) {
            remove.addEventListener('click', function () {
                pill.remove();
                tags = tags.filter(function (t) { return t !== text; });
                save();
            });
        }
        tagsEl.appendChild(pill);
    }

    function saveLocal() {
        if (!LS_KEY) return;
        try { localStorage.setItem(LS_KEY, JSON.stringify(tags)); } catch (e) {}
    }

    function save() {
        saveLocal();
        if (!SAVE_URL) return;
        var body = {};
        body[FIELD] = tags;
        fetch(SAVE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify(body),
        }).catch(function () {});
    }

    function commit() {
        if (!mainInput) return;
        var main = mainInput.value.trim();
        if (!main) return;

        var pair = (IS_PAIRED && pairInput) ? pairInput.value.trim() : '';
        var tag  = pair ? (main + ' ' + JOIN + ' ' + pair) : main;

        if (tags.indexOf(tag) === -1) {
            tags.push(tag);
            renderPill(tag);
            save();
        }

        mainInput.value = '';
        if (pairInput) pairInput.value = '';
        hide(mainDd);
        hide(pairDd);
        mainInput.focus();
    }

    function hide(dd) { if (dd) dd.style.display = 'none'; }

    /**
     * Wire a type-ahead. `onPick` decides what selecting a term does: on the
     * primary input of a paired box it moves focus to the qualifier instead of
     * committing, because "Fever" on its own is not the tag the clinician means.
     */
    function typeahead(input, dd, category, onPick) {
        if (!input || !dd || !category) return;
        var timer;

        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (!q) { hide(dd); return; }

            timer = setTimeout(function () {
                fetch(TERM_URL + '?category=' + encodeURIComponent(category) + '&q=' + encodeURIComponent(q),
                      { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        var items = Array.isArray(data) ? data : [];
                        dd.innerHTML = '';
                        if (!items.length) { hide(dd); return; }
                        items.forEach(function (item) {
                            var term = (item && typeof item === 'object' && item.term) ? item.term : String(item);
                            var el = document.createElement('div');
                            el.className = 'dd-item';
                            el.textContent = term;
                            el.addEventListener('mousedown', function (e) {
                                e.preventDefault();
                                input.value = term;
                                hide(dd);
                                onPick(term);
                            });
                            dd.appendChild(el);
                        });
                        dd.style.display = 'block';
                    })
                    .catch(function () { hide(dd); });
            }, 300);
        });

        input.addEventListener('blur', function () {
            setTimeout(function () { hide(dd); }, 150);
        });
    }

    if (mainInput) {
        typeahead(mainInput, mainDd, CATEGORY, function () {
            if (IS_PAIRED && pairInput) { pairInput.focus(); } else { commit(); }
        });

        mainInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); commit(); }
            if (e.key === 'Escape') hide(mainDd);
        });
    }

    if (pairInput) {
        typeahead(pairInput, pairDd, PAIR_CAT, function () { commit(); });

        pairInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); hide(pairDd); commit(); }
            if (e.key === 'Escape') hide(pairDd);
        });
    }

    if (addBtn) addBtn.addEventListener('click', commit);

    window.addEventListener('beforeunload', function () { try { save(); } catch (e) {} });
});
</script>
@endpush
@endif

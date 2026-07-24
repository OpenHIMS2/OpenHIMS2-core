{{--
  Chip and type-ahead styling shared by every component that renders tags or a
  suggestion dropdown — the terminology boxes, the drug-name autocompletes and
  the allergy list. @once inside a shared partial keys off this file, so any
  number of components can include it and the rules are emitted once.
--}}
@once
@push('styles')
<style>
    .tag-pill { display:inline-flex; align-items:center; gap:.3rem; background:#e2e8f0;
                border:1px solid #cbd5e1; border-radius:1rem; padding:.2rem .65rem;
                font-size:.8rem; color:#334155; }
    .tag-pill .remove-tag { cursor:pointer; font-size:.85rem; color:#94a3b8; line-height:1; }
    .tag-pill .remove-tag:hover { color:#ef4444; }
    .allergy-pill { background:#ffe4e6; border-color:#fca5a5; color:#9f1239; }

    .tag-input-wrap { position:relative; }
    .tag-dropdown { position:absolute; top:100%; left:0; right:0; z-index:50;
                    background:#fff; border:1px solid #dee2e6; border-radius:.375rem;
                    max-height:200px; overflow-y:auto; display:none;
                    box-shadow:0 4px 12px rgba(0,0,0,.08); }
    .tag-dropdown .dd-item { padding:.5rem .75rem; cursor:pointer; font-size:.875rem; }
    .tag-dropdown .dd-item:hover { background:#f1f5f9; }

    .tags-container { display:flex; flex-wrap:wrap; gap:.35rem; min-height:1.5rem; }
    .save-indicator { font-size:.75rem; color:#16a34a; opacity:0; transition:opacity .3s; }
    .save-indicator.show { opacity:1; }
</style>
@endpush
@endonce

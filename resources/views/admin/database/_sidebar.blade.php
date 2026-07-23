@php
    /** @var array $tables  @var string|null $active */
    $active = $active ?? null;
@endphp

@push('styles')
<style>
    /* ── Database console shell ───────────────────────────────────────────── */
    .db-shell { display:flex; gap:1rem; align-items:flex-start; }
    .db-side  { width:250px; flex:0 0 250px; }
    .db-main  { flex:1; min-width:0; }

    .db-side-card {
        background:#fff; border:1px solid #e5e7eb; border-radius:.75rem; overflow:hidden;
        position:sticky; top:1rem;
    }
    .db-side-head {
        padding:.55rem .75rem; border-bottom:1px solid #eef1f4; background:#f9fafb;
        font-size:.7rem; letter-spacing:.05em; text-transform:uppercase; color:#6b7280; font-weight:700;
        display:flex; align-items:center; justify-content:space-between;
    }
    .db-side-search { padding:.5rem .6rem; border-bottom:1px solid #eef1f4; }
    .db-side-search input {
        width:100%; border:1px solid #e5e7eb; border-radius:.45rem; padding:.35rem .6rem;
        font-size:.8rem; background:#f9fafb;
    }
    .db-side-search input:focus { outline:none; border-color:#93c5fd; background:#fff; box-shadow:0 0 0 3px rgba(59,130,246,.12); }
    .db-tables { list-style:none; margin:0; padding:.35rem; max-height:calc(100vh - 12rem); overflow-y:auto; }
    .db-tables li a {
        display:flex; align-items:center; gap:.5rem; padding:.35rem .5rem; border-radius:.45rem;
        text-decoration:none; color:#374151; font-size:.82rem;
    }
    .db-tables li a:hover { background:#f3f4f6; }
    .db-tables li a.active { background:#dbeafe; color:#1d4ed8; font-weight:600; }
    .db-tables li a .nm { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-family:var(--mono, ui-monospace, monospace); }
    .db-tables li a .ct { font-size:.68rem; color:#9ca3af; font-variant-numeric:tabular-nums; }
    .db-tables li a.active .ct { color:#3b82f6; }
    .db-side-empty { padding:1.5rem .75rem; text-align:center; color:#9ca3af; font-size:.8rem; }

    /* ── Tabs ─────────────────────────────────────────────────────────────── */
    .db-tabs { display:flex; gap:.25rem; border-bottom:1px solid #e5e7eb; margin-bottom:1rem; }
    .db-tab {
        padding:.5rem .9rem; font-size:.85rem; font-weight:600; color:#6b7280; text-decoration:none;
        border-bottom:2px solid transparent; display:inline-flex; align-items:center; gap:.4rem;
    }
    .db-tab:hover { color:#374151; }
    .db-tab.active { color:#2563eb; border-bottom-color:#2563eb; }

    /* ── Data grid ────────────────────────────────────────────────────────── */
    .db-card { background:#fff; border:1px solid #e5e7eb; border-radius:.75rem; overflow:hidden; }
    .db-grid-wrap { overflow:auto; max-height:65vh; }
    table.db-grid { width:100%; border-collapse:separate; border-spacing:0; font-size:.8rem; margin:0; }
    table.db-grid thead th {
        position:sticky; top:0; z-index:1; background:#f8fafc; color:#374151; font-weight:600;
        text-align:left; padding:.5rem .7rem; border-bottom:1px solid #e5e7eb; white-space:nowrap;
        font-family:var(--mono, ui-monospace, monospace);
    }
    table.db-grid thead th .ty { display:block; font-weight:400; font-size:.66rem; color:#9ca3af; }
    table.db-grid thead th.pk { color:#b45309; }
    table.db-grid tbody td {
        padding:.4rem .7rem; border-bottom:1px solid #f1f5f9; white-space:nowrap;
        font-family:var(--mono, ui-monospace, monospace); color:#1f2937; max-width:22rem;
        overflow:hidden; text-overflow:ellipsis;
    }
    table.db-grid tbody tr:hover td { background:#f8fafc; }
    table.db-grid tbody td.rownum { color:#9ca3af; text-align:right; background:#fbfcfe; position:sticky; left:0; }
    .db-null { color:#c026d3; font-style:italic; opacity:.7; }
    .db-badge-pk { font-size:.6rem; background:#fef3c7; color:#b45309; border-radius:.3rem; padding:0 .25rem; margin-left:.25rem; }

    @media (max-width:820px){
        .db-shell{flex-direction:column}
        .db-side{width:100%;flex:0 0 auto}
        .db-side-card{position:static}
        .db-tables{max-height:16rem}
    }
</style>
@endpush

<aside class="db-side">
    <div class="db-side-card">
        <div class="db-side-head">
            <span><i class="bi bi-table me-1"></i>Tables</span>
            <span class="badge text-bg-light border fw-normal">{{ count($tables) }}</span>
        </div>
        <div class="db-side-search">
            <input type="text" id="dbTableFilter" placeholder="Filter tables…" autocomplete="off">
        </div>
        <ul class="db-tables" id="dbTableList">
            @forelse($tables as $t)
            <li>
                <a href="{{ route('admin.database.table', ['name' => $t['name']]) }}"
                   data-name="{{ strtolower($t['name']) }}"
                   class="{{ $active === $t['name'] ? 'active' : '' }}">
                    <i class="bi bi-table"></i>
                    <span class="nm">{{ $t['name'] }}</span>
                    <span class="ct">{{ number_format($t['count'] ?? $t['rows_approx'] ?? 0) }}</span>
                </a>
            </li>
            @empty
            <li class="db-side-empty">No tables in this database.</li>
            @endforelse
        </ul>
    </div>
</aside>

@push('scripts')
<script>
    (function () {
        var box = document.getElementById('dbTableFilter');
        if (!box) return;
        box.addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            document.querySelectorAll('#dbTableList li').forEach(function (li) {
                var a = li.querySelector('a[data-name]');
                if (!a) return;
                li.style.display = (!q || a.dataset.name.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    })();
</script>
@endpush

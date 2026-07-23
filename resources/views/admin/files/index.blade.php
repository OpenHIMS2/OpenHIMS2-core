@extends('layouts.admin')
@section('title', 'File manager')

@push('styles')
<style>
    /* ── File manager surface ─────────────────────────────────────────────── */
    .fm-shell { --fm-border:#e5e7eb; --fm-muted:#6b7280; }
    .fm-toolbar {
        background:#fff; border:1px solid var(--fm-border); border-radius:.75rem;
        padding:.6rem .75rem;
    }
    .fm-crumbs { display:flex; align-items:center; flex-wrap:wrap; gap:.15rem; font-size:.85rem; }
    .fm-crumbs a {
        color:#374151; text-decoration:none; padding:.15rem .5rem; border-radius:.4rem;
        display:inline-flex; align-items:center; gap:.3rem;
    }
    .fm-crumbs a:hover { background:#eef2ff; color:#4338ca; }
    .fm-crumbs .sep { color:#cbd5e1; font-size:.7rem; }
    .fm-crumbs .cur { color:#111827; font-weight:600; padding:.15rem .5rem; }

    .fm-search { position:relative; min-width:220px; }
    .fm-search i { position:absolute; left:.7rem; top:50%; transform:translateY(-50%); color:#9ca3af; }
    .fm-search input {
        border:1px solid var(--fm-border); border-radius:.5rem; padding:.4rem .7rem .4rem 2rem;
        font-size:.85rem; width:100%; background:#f9fafb;
    }
    .fm-search input:focus { outline:none; border-color:#93c5fd; background:#fff; box-shadow:0 0 0 3px rgba(59,130,246,.12); }

    .fm-card { background:#fff; border:1px solid var(--fm-border); border-radius:.75rem; overflow:hidden; }
    .fm-head {
        display:grid; grid-template-columns:1.4rem 1fr 7rem 10rem 6.5rem; gap:1rem;
        padding:.6rem 1.1rem; font-size:.7rem; letter-spacing:.05em; text-transform:uppercase;
        color:#9ca3af; font-weight:600; background:#f9fafb; border-bottom:1px solid var(--fm-border);
    }
    .fm-row {
        display:grid; grid-template-columns:1.4rem 1fr 7rem 10rem 6.5rem; gap:1rem; align-items:center;
        padding:.55rem 1.1rem; border-bottom:1px solid #f1f5f9; font-size:.875rem;
        text-decoration:none; color:inherit; transition:background .12s;
    }
    .fm-check { display:grid; place-items:center; }
    .fm-check input { cursor:pointer; }
    .fm-row.is-selected { background:#eff6ff; }
    .fm-row:last-child { border-bottom:0; }
    .fm-row:hover { background:#f8fafc; }
    .fm-name { display:flex; align-items:center; gap:.65rem; min-width:0; }
    .fm-name .ico {
        width:2rem; height:2rem; border-radius:.5rem; display:grid; place-items:center;
        font-size:1rem; flex:0 0 auto;
    }
    .fm-name .txt { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-weight:500; color:#1f2937; }
    .fm-sub { font-size:.72rem; color:#9ca3af; font-weight:400; margin-top:.05rem; }
    .fm-meta { font-size:.8rem; color:var(--fm-muted); font-variant-numeric:tabular-nums; }
    .fm-badge-ro { font-size:.68rem; color:#9ca3af; background:#f3f4f6; border-radius:.4rem; padding:.15rem .5rem; }
    .fm-edit {
        font-size:.75rem; font-weight:600; color:#2563eb; text-decoration:none;
        border:1px solid #dbeafe; background:#eff6ff; border-radius:.45rem; padding:.28rem .6rem;
        display:inline-flex; align-items:center; gap:.3rem;
    }
    .fm-edit:hover { background:#2563eb; color:#fff; border-color:#2563eb; }
    .fm-empty { padding:3rem 1rem; text-align:center; color:#9ca3af; }

    /* File-type accent colours */
    .t-folder{background:#fef3c7;color:#d97706} .t-php{background:#ede9fe;color:#7c3aed}
    .t-js{background:#fef9c3;color:#ca8a04} .t-css{background:#dbeafe;color:#2563eb}
    .t-html{background:#ffedd5;color:#ea580c} .t-json{background:#dcfce7;color:#16a34a}
    .t-md{background:#e0f2fe;color:#0284c7} .t-img{background:#fce7f3;color:#db2777}
    .t-doc{background:#f3f4f6;color:#4b5563} .t-lock{background:#f3f4f6;color:#6b7280}

    @media (max-width:640px){
        .fm-head{display:none}
        .fm-row{grid-template-columns:1.4rem 1fr auto; gap:.5rem}
        .fm-row .fm-meta.mod{display:none}
    }
</style>
@endpush

@section('content')
<div class="fm-shell">
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <h4 class="fw-bold mb-0"><i class="bi bi-folder-fill me-2 text-warning"></i>File manager</h4>
        <div class="d-flex align-items-center gap-2">
            <span class="badge text-bg-light border fw-normal">
                <i class="bi bi-hdd-network me-1"></i>{{ basename(base_path()) }}
            </span>
            <span class="badge text-bg-light border fw-normal">
                {{ count($dirs) }} folders · {{ count($files) }} files
            </span>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success d-flex align-items-center gap-2 py-2 small border-0" style="background:#ecfdf5;">
        <i class="bi bi-check-circle-fill"></i>{{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger d-flex align-items-center gap-2 py-2 small border-0" style="background:#fef2f2;">
        <i class="bi bi-exclamation-triangle-fill"></i>{{ $errors->first() }}
    </div>
    @endif

    {{-- ── Action buttons ───────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#fmNewFile">
            <i class="bi bi-file-earmark-plus me-1"></i>Add new file
        </button>
        <button type="button" class="btn btn-warning btn-sm text-dark" data-bs-toggle="modal" data-bs-target="#fmNewFolder">
            <i class="bi bi-folder-plus me-1"></i>Add new folder
        </button>
        <button type="submit" form="fmDeleteForm" class="btn btn-outline-danger btn-sm ms-auto" id="fmDeleteBtn" disabled>
            <i class="bi bi-trash me-1"></i>Delete selected <span id="fmSelCount" class="badge text-bg-danger ms-1 d-none">0</span>
        </button>
    </div>

    <div class="alert alert-warning d-flex align-items-start gap-2 py-2 small border-0" style="background:#fffbeb;">
        <i class="bi bi-shield-exclamation mt-1"></i>
        <div>Editing these files changes the running application directly. Dependency,
            build and secret files (<span class="font-monospace">vendor</span>,
            <span class="font-monospace">node_modules</span>, <span class="font-monospace">.env</span>, …)
            are hidden and cannot be opened here.</div>
    </div>

    {{-- ── Toolbar: breadcrumbs + search ────────────────────────────────────── --}}
    <div class="fm-toolbar d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <nav class="fm-crumbs" aria-label="breadcrumb">
            <a href="{{ route('admin.files.index') }}"><i class="bi bi-house-door-fill"></i></a>
            @foreach($crumbs as $c)
                <span class="sep"><i class="bi bi-chevron-right"></i></span>
                @if(!$loop->last)
                    <a href="{{ route('admin.files.index', ['path' => $c['path']]) }}">{{ $c['name'] }}</a>
                @else
                    <span class="cur">{{ $c['name'] }}</span>
                @endif
            @endforeach
        </nav>
        <div class="fm-search">
            <i class="bi bi-search"></i>
            <input type="text" id="fmFilter" placeholder="Filter this folder…" autocomplete="off">
        </div>
    </div>

    {{-- ── Listing ──────────────────────────────────────────────────────────── --}}
    <div class="fm-card">
        <div class="fm-head">
            <div class="fm-check"><input type="checkbox" id="fmSelectAll" title="Select all"></div>
            <div>Name</div>
            <div class="text-end">Size</div>
            <div class="text-end">Modified</div>
            <div class="text-end">Action</div>
        </div>

        <div id="fmList">
            @if($rel !== '')
            <a class="fm-row" href="{{ route('admin.files.index', ['path' => trim(dirname($rel) === '.' ? '' : dirname($rel), '/')]) }}">
                <div></div>
                <div class="fm-name">
                    <span class="ico t-folder"><i class="bi bi-arrow-90deg-up"></i></span>
                    <span class="txt text-muted">..</span>
                </div>
                <div></div><div></div><div></div>
            </a>
            @endif

            @foreach($dirs as $d)
            <a class="fm-row fm-item" data-name="{{ strtolower($d['name']) }}"
               href="{{ route('admin.files.index', ['path' => $d['path']]) }}">
                <div class="fm-check">
                    <input type="checkbox" class="fm-sel" value="{{ $d['path'] }}" aria-label="Select {{ $d['name'] }}">
                </div>
                <div class="fm-name">
                    <span class="ico t-folder"><i class="bi bi-folder-fill"></i></span>
                    <span class="txt">{{ $d['name'] }}</span>
                </div>
                <div class="fm-meta text-end">—</div>
                <div class="fm-meta mod text-end">{{ $d['modified'] ? \Carbon\Carbon::createFromTimestamp($d['modified'])->diffForHumans(null, true) . ' ago' : '' }}</div>
                <div class="text-end"><i class="bi bi-chevron-right text-muted small"></i></div>
            </a>
            @endforeach

            @foreach($files as $f)
            @php
                $t = match(true) {
                    $f['ext']==='php' => ['t-php','bi-filetype-php'],
                    in_array($f['ext'],['js','ts','vue','map']) => ['t-js','bi-filetype-js'],
                    in_array($f['ext'],['css','scss']) => ['t-css','bi-filetype-css'],
                    in_array($f['ext'],['html','htm','xml']) => ['t-html','bi-filetype-html'],
                    in_array($f['ext'],['json','webmanifest']) => ['t-json','bi-filetype-json'],
                    in_array($f['ext'],['md','txt','csv']) => ['t-md','bi-file-earmark-text'],
                    in_array($f['ext'],['png','jpg','jpeg','gif','svg','webp','ico']) => ['t-img','bi-file-earmark-image'],
                    in_array($f['ext'],['lock','sql']) => ['t-lock','bi-file-earmark-lock'],
                    default => ['t-doc','bi-file-earmark'],
                };
            @endphp
            <a class="fm-row fm-item" data-name="{{ strtolower($f['name']) }}"
               @if($f['editable']) href="{{ route('admin.files.edit', ['path' => $f['path']]) }}" @else href="javascript:void(0)" style="cursor:default" @endif>
                <div class="fm-check">
                    <input type="checkbox" class="fm-sel" value="{{ $f['path'] }}" aria-label="Select {{ $f['name'] }}">
                </div>
                <div class="fm-name">
                    <span class="ico {{ $t[0] }}"><i class="bi {{ $t[1] }}"></i></span>
                    <span class="txt">{{ $f['name'] }}
                        <span class="fm-sub d-block">{{ strtoupper($f['ext'] ?: 'file') }}</span>
                    </span>
                </div>
                <div class="fm-meta text-end font-monospace">
                    {{ $f['size'] < 1024 ? $f['size'] . ' B' : number_format($f['size'] / 1024, 1) . ' KB' }}
                </div>
                <div class="fm-meta mod text-end">{{ $f['modified'] ? \Carbon\Carbon::createFromTimestamp($f['modified'])->diffForHumans(null, true) . ' ago' : '' }}</div>
                <div class="text-end">
                    @if($f['editable'])
                        <span class="fm-edit"><i class="bi bi-pencil-square"></i>Edit</span>
                    @else
                        <span class="fm-badge-ro">read-only</span>
                    @endif
                </div>
            </a>
            @endforeach

            @if(empty($dirs) && empty($files))
            <div class="fm-empty"><i class="bi bi-folder2-open d-block mb-2" style="font-size:1.6rem;"></i>This folder is empty.</div>
            @endif
        </div>
        <div class="fm-empty d-none" id="fmNoMatch">
            <i class="bi bi-search d-block mb-2" style="font-size:1.4rem;"></i>Nothing matches that filter.
        </div>
    </div>
</div>

{{-- ── Delete form (selected paths injected by JS on submit) ─────────────────── --}}
<form id="fmDeleteForm" method="POST" action="{{ route('admin.files.destroy') }}"
      onsubmit="return fmConfirmDelete(this);">
    @csrf
    @method('DELETE')
    <input type="hidden" name="path" value="{{ $rel }}">
    <div id="fmDeleteInputs"></div>
</form>

{{-- ── New file modal ───────────────────────────────────────────────────────── --}}
<div class="modal fade" id="fmNewFile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('admin.files.file.store') }}">
            @csrf
            <input type="hidden" name="path" value="{{ $rel }}">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-file-earmark-plus me-2 text-primary"></i>Add new file</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">File name</label>
                <input type="text" name="name" class="form-control" placeholder="example.php" required autofocus>
                <div class="form-text">Created in <span class="font-monospace">{{ $rel === '' ? '/' : $rel }}</span>. Must be an editable text type (php, js, css, json, md, …).</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>Create file</button>
            </div>
        </form>
    </div>
</div>

{{-- ── New folder modal ─────────────────────────────────────────────────────── --}}
<div class="modal fade" id="fmNewFolder" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('admin.files.folder.store') }}">
            @csrf
            <input type="hidden" name="path" value="{{ $rel }}">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-folder-plus me-2 text-warning"></i>Add new folder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Folder name</label>
                <input type="text" name="name" class="form-control" placeholder="my-folder" required>
                <div class="form-text">Created in <span class="font-monospace">{{ $rel === '' ? '/' : $rel }}</span>.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning btn-sm text-dark"><i class="bi bi-check-lg me-1"></i>Create folder</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var box = document.getElementById('fmFilter');
        var none = document.getElementById('fmNoMatch');
        if (box) {
            box.addEventListener('input', function () {
                var q = this.value.trim().toLowerCase();
                var shown = 0;
                document.querySelectorAll('#fmList .fm-item').forEach(function (row) {
                    var hit = !q || row.dataset.name.indexOf(q) !== -1;
                    row.style.display = hit ? '' : 'none';
                    if (hit) shown++;
                });
                none.classList.toggle('d-none', shown !== 0 || !q);
            });
        }

        // ── Selection ─────────────────────────────────────────────────────────
        var checks    = Array.prototype.slice.call(document.querySelectorAll('.fm-sel'));
        var selectAll = document.getElementById('fmSelectAll');
        var delBtn    = document.getElementById('fmDeleteBtn');
        var count     = document.getElementById('fmSelCount');

        function selected() { return checks.filter(function (c) { return c.checked; }); }

        function sync() {
            var n = selected().length;
            if (delBtn) delBtn.disabled = n === 0;
            if (count) {
                count.textContent = n;
                count.classList.toggle('d-none', n === 0);
            }
            if (selectAll) {
                selectAll.checked = n > 0 && n === checks.length;
                selectAll.indeterminate = n > 0 && n < checks.length;
            }
        }

        checks.forEach(function (c) {
            // A checkbox lives inside a row that is itself a link — keep the
            // click from navigating, and reflect selection on the row.
            c.addEventListener('click', function (e) { e.stopPropagation(); });
            c.addEventListener('change', function () {
                var row = c.closest('.fm-row');
                if (row) row.classList.toggle('is-selected', c.checked);
                sync();
            });
        });

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checks.forEach(function (c) {
                    if (c.closest('.fm-row').style.display === 'none') return; // skip filtered-out
                    c.checked = selectAll.checked;
                    c.closest('.fm-row').classList.toggle('is-selected', c.checked);
                });
                sync();
            });
        }

        // ── Delete: inject selected paths, then confirm ───────────────────────
        window.fmConfirmDelete = function (form) {
            var chosen = selected();
            if (!chosen.length) return false;
            if (!confirm('Delete ' + chosen.length + ' selected item(s)? Folders are removed with all their contents. This cannot be undone.')) {
                return false;
            }
            var bin = document.getElementById('fmDeleteInputs');
            bin.innerHTML = '';
            chosen.forEach(function (c) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'paths[]';
                input.value = c.value;
                bin.appendChild(input);
            });
            return true;
        };
    })();
</script>
@endpush

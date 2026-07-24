@extends('layouts.admin')
@section('title', ($entry['name'] ?? $code) . ' — Module')

@push('styles')
<style>
    .iop-code {
        font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
        font-size:.78rem; background:#0f172a; color:#e2e8f0;
        border-radius:.4rem; padding:.75rem .9rem; overflow-x:auto; white-space:pre;
        max-height: 480px; overflow-y:auto;
    }
    .mono-sm { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.74rem; }
    .status-chip { font-size:.65rem; border-radius:.25rem; padding:.15rem .45rem; font-weight:600; }
    .chip-enabled   { color:#166534; background:#dcfce7; border:1px solid #bbf7d0; }
    .chip-disabled  { color:#92400e; background:#fef3c7; border:1px solid #fde68a; }
    .chip-available { color:#475569; background:#f1f5f9; border:1px solid #e2e8f0; }
    .scope-pill {
        font-size:.62rem; background:#eef2ff; color:#4338ca;
        border:1px solid #c7d2fe; border-radius:.25rem; padding:.05rem .3rem;
        white-space:nowrap; display:inline-block; margin:.05rem;
    }
    .key-reveal {
        font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
        font-size:.82rem; word-break:break-all; background:#fff;
        border:1px dashed #16a34a; border-radius:.4rem; padding:.6rem .75rem;
    }
    details.code-file { border:1px solid #e5e7eb; border-radius:.4rem; margin-bottom:.6rem; background:#fff; }
    details.code-file > summary {
        cursor:pointer; padding:.5rem .75rem; font-size:.8rem; font-weight:600;
        list-style:none; display:flex; align-items:center; gap:.5rem;
    }
    details.code-file > summary::-webkit-details-marker { display:none; }
    details.code-file[open] > summary { border-bottom:1px solid #e5e7eb; }
    details.code-file .code-body { padding:.5rem; position:relative; }
    .file-table td, .file-table th { font-size:.76rem; }
</style>
@endpush

@section('content')

@php($status = $entry['status'] ?? 'available')

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="fw-bold mb-0">
        <a href="{{ route('admin.modules.index') }}" class="text-decoration-none text-muted">
            <i class="bi bi-puzzle-fill me-1"></i>Modules
        </a>
        <span class="text-muted mx-1">/</span>{{ $entry['name'] ?? $code }}
        <span class="mono-sm text-muted ms-2">{{ $code }} · v{{ $entry['version'] ?? '?' }}</span>
    </h4>
    <div class="d-flex align-items-center gap-2">
        @if($status === 'enabled')
            <span class="status-chip chip-enabled">INSTALLED · ENABLED</span>
            <form method="POST" action="{{ route('admin.modules.disable', $code) }}">@csrf
                <button class="btn btn-sm btn-outline-warning"><i class="bi bi-pause-circle me-1"></i>Disable</button>
            </form>
        @elseif($status === 'disabled')
            <span class="status-chip chip-disabled">INSTALLED · DISABLED</span>
            <form method="POST" action="{{ route('admin.modules.enable', $code) }}">@csrf
                <button class="btn btn-sm btn-success"><i class="bi bi-play-circle me-1"></i>Enable</button>
            </form>
        @endif
        @if(in_array($status, ['enabled', 'disabled']))
            <form method="POST" action="{{ route('admin.modules.uninstall', $code) }}">
                @csrf
                <button type="button" class="btn btn-sm btn-outline-danger"
                        onclick="confirmDialog({
                            title: 'Uninstall module',
                            body: 'Uninstall this module? This removes EVERYTHING it installed: its database tables (data permanently lost), its blades, routes and code, its templates — and every unit built on its template, together with those units\' views, assignments and queue records. Patients themselves are kept. The package stays on disk for a fresh reinstall.',
                            confirmText: 'Uninstall',
                            confirmClass: 'btn-danger',
                            icon: 'bi-trash3-fill text-danger'
                        }, () => this.closest('form').submit())">
                    <i class="bi bi-trash3 me-1"></i>Uninstall
                </button>
            </form>
        @endif
        @if($status === 'available')
            <span class="status-chip chip-available">NOT INSTALLED</span>
            <form method="POST" action="{{ route('admin.modules.install', $code) }}">
                @csrf
                <button type="button" class="btn btn-sm btn-primary"
                        onclick="confirmDialog({
                            title: 'Install module',
                            body: 'Install this module? It will copy {{ count($copyPlan) }} files and run its migrations against the database. No composer step is required. The module is installed switched OFF — press Enable afterwards to activate it.',
                            confirmText: 'Install',
                            confirmClass: 'btn-primary',
                            icon: 'bi-box-arrow-in-down text-primary'
                        }, () => this.closest('form').submit())">
                    <i class="bi bi-box-arrow-in-down me-1"></i>Install
                </button>
            </form>
        @endif
    </div>
</div>

@if(session('new_api_key'))
<div class="alert border-0 shadow-sm mb-3" style="background:#f0fdf4;border:1px solid #bbf7d0!important">
    <div class="d-flex align-items-center gap-2 mb-2">
        <i class="bi bi-key-fill text-success"></i>
        <strong class="small">Module service API key — copy it now</strong>
    </div>
    <div class="key-reveal mb-2" id="new-key">{{ session('new_api_key') }}</div>
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-success" onclick="copyKey(this)"><i class="bi bi-clipboard me-1"></i>Copy key</button>
        <span class="text-muted" style="font-size:.72rem">
            Authenticates this module's HTTP API calls. Only a hash is stored; it cannot be shown again.
        </span>
    </div>
</div>
@endif

@if(session('success'))<div class="alert alert-success py-2 small">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger py-2 small">{{ session('error') }}</div>@endif

@if($entry['missing_package'] ?? false)
<div class="alert alert-danger py-2 small">
    <i class="bi bi-exclamation-triangle me-1"></i>
    This module is installed but its package folder is missing from <span class="mono-sm">modules/{{ $code }}</span> —
    the code views below are unavailable.
</div>
@endif

{{-- ── Tabs ─────────────────────────────────────────────────────────────── --}}
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#pane-overview" type="button"><i class="bi bi-info-circle me-1"></i>Overview</button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#pane-db" type="button"><i class="bi bi-database me-1"></i>Database <span class="badge bg-secondary ms-1">{{ count($files['migrations'] ?? []) }}</span></button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#pane-seeders" type="button"><i class="bi bi-droplet me-1"></i>Seeders <span class="badge bg-secondary ms-1">{{ count($files['seeders'] ?? []) }}</span></button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#pane-views" type="button"><i class="bi bi-window me-1"></i>Views <span class="badge bg-secondary ms-1">{{ count($files['views'] ?? []) }}</span></button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#pane-src" type="button"><i class="bi bi-filetype-php me-1"></i>Source <span class="badge bg-secondary ms-1">{{ count($files['src'] ?? []) + count($files['routes'] ?? []) }}</span></button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#pane-api" type="button"><i class="bi bi-plug me-1"></i>API</button></li>
</ul>

<div class="tab-content">

    {{-- ── Overview ─────────────────────────────────────────────────────── --}}
    <div class="tab-pane fade show active" id="pane-overview">
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card border shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold small"><i class="bi bi-card-text me-1"></i>What this module provides</div>
                    <div class="card-body">
                        <p class="small text-muted">{{ $entry['description'] ?: 'No description.' }}</p>
                        <table class="table table-sm file-table mb-2">
                            <tr><th style="width:40%">Unit template</th>
                                <td>{{ $manifest['unit_template']['name'] ?? '—' }}
                                    <span class="mono-sm text-muted">({{ $manifest['unit_template']['code'] ?? '—' }})</span></td></tr>
                            <tr><th>Capabilities</th>
                                <td>@foreach($manifest['unit_template']['capabilities'] ?? [] as $cap)<span class="scope-pill">{{ $cap }}</span>@endforeach</td></tr>
                            <tr><th>Requires core</th><td class="mono-sm">{{ $manifest['requires']['core'] ?? 'any' }}</td></tr>
                            <tr><th>Clinical views</th>
                                <td>
                                    @foreach($manifest['view_templates'] ?? [] as $vt)
                                        <div class="small">{{ $vt['name'] }} <span class="mono-sm text-muted">→ {{ $vt['blade_path'] }}</span></div>
                                    @endforeach
                                </td></tr>
                            @if(!empty($manifest['terminology']))
                            <tr><th>Terminology boxes</th>
                                <td>@foreach($manifest['terminology'] as $box)<div class="small">{{ $box['name'] }} <span class="mono-sm text-muted">({{ $box['code_system'] ?? 'free text' }})</span></div>@endforeach</td></tr>
                            @endif
                            @if(!empty($manifest['reports']))
                            <tr><th>Reports</th>
                                <td>@foreach($manifest['reports'] as $r)<div class="small">{{ $r['name'] }}</div>@endforeach</td></tr>
                            @endif
                            @if(!empty($manifest['fhir']['resources']))
                            <tr><th>FHIR resources</th>
                                <td>@foreach($manifest['fhir']['resources'] as $res => $mapper)<span class="scope-pill">{{ $res }}</span>@endforeach</td></tr>
                            @endif
                        </table>

                        @if($module)
                        <hr>
                        <table class="table table-sm file-table mb-0">
                            <tr><th style="width:40%">Installed</th><td>{{ $module->installed_at?->format('d M Y H:i') }} by {{ $module->installer?->name ?? '—' }}</td></tr>
                            <tr><th>Installed version</th><td class="mono-sm">v{{ $module->version }}</td></tr>
                            <tr><th>Service key</th><td class="mono-sm">{{ $module->apiKey?->key_prefix ?? '—' }}…</td></tr>
                        </table>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold small"><i class="bi bi-list-ol me-1"></i>What install executes</div>
                    <div class="card-body">
                        <ol class="small text-muted mb-3">
                            <li>Copy the {{ count($copyPlan) }} package files listed below into the application.</li>
                            <li>Run the module's migrations (Database tab) — creates its tables only.</li>
                            <li>Register its unit template, clinical view templates and terminology boxes.</li>
                            <li>Run its seeders (Seeders tab).</li>
                            <li>Issue the module's service API key with the scopes on the API tab.</li>
                        </ol>
                        <div style="max-height:340px;overflow-y:auto">
                            <table class="table table-sm table-striped file-table mb-0">
                                <thead><tr><th>Package file</th><th>Copied to</th></tr></thead>
                                <tbody>
                                    @forelse($copyPlan as $pair)
                                        <tr><td class="mono-sm">{{ $pair['source'] }}</td><td class="mono-sm">{{ $pair['target'] }}</td></tr>
                                    @empty
                                        <tr><td colspan="2" class="text-muted">Nothing to copy.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($module && $module->filesCopied->isNotEmpty())
                            <div class="small text-muted mt-2">
                                <i class="bi bi-check-circle text-success me-1"></i>{{ $module->filesCopied->count() }} files
                                copied on {{ $module->filesCopied->first()->copied_at?->format('d M Y H:i') }}.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Database ─────────────────────────────────────────────────────── --}}
    <div class="tab-pane fade" id="pane-db">
        <p class="small text-muted">
            Migrations the installer runs with
            <span class="mono-sm">php artisan migrate --path={{ $manifest['copies']['migrations'] ?? 'database/migrations/modules/…' }}</span>.
            The default <span class="mono-sm">migrate</span> never sees them — module tables exist only if the module was installed.
        </p>
        @forelse($files['migrations'] ?? [] as $file)
            @include('admin.modules._code_file', ['file' => $file])
        @empty
            <div class="text-muted small">This module creates no tables of its own.</div>
        @endforelse
        @if($module && $module->migrationsRan->isNotEmpty())
            <div class="card border shadow-sm mt-3">
                <div class="card-header bg-white fw-semibold small">Migration ledger</div>
                <div class="card-body p-2">
                    <table class="table table-sm file-table mb-0">
                        <thead><tr><th>Migration</th><th>Batch</th><th>Ran</th></tr></thead>
                        <tbody>
                        @foreach($module->migrationsRan as $mig)
                            <tr><td class="mono-sm">{{ $mig->migration }}</td><td>{{ $mig->batch }}</td><td>{{ $mig->ran_at?->format('d M Y H:i') }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- ── Seeders ──────────────────────────────────────────────────────── --}}
    <div class="tab-pane fade" id="pane-seeders">
        <p class="small text-muted">Run by the installer after migration; each is idempotent.</p>
        @forelse($files['seeders'] ?? [] as $file)
            @include('admin.modules._code_file', ['file' => $file])
        @empty
            <div class="text-muted small">This module has no seeders.</div>
        @endforelse
    </div>

    {{-- ── Views ────────────────────────────────────────────────────────── --}}
    <div class="tab-pane fade" id="pane-views">
        <p class="small text-muted">
            Blade files copied to <span class="mono-sm">{{ $manifest['copies']['views'] ?? 'resources/views/clinical/…' }}</span> —
            the pages clinical users see.
        </p>
        @forelse($files['views'] ?? [] as $file)
            @include('admin.modules._code_file', ['file' => $file])
        @empty
            <div class="text-muted small">No view files.</div>
        @endforelse
    </div>

    {{-- ── Source (controllers, models, routes) ─────────────────────────── --}}
    <div class="tab-pane fade" id="pane-src">
        @if(!empty($files['routes']))
            <h6 class="small fw-semibold text-muted text-uppercase">Routes → <span class="mono-sm">{{ $manifest['copies']['routes'] ?? '' }}</span></h6>
            @foreach($files['routes'] as $file)
                @include('admin.modules._code_file', ['file' => $file])
            @endforeach
        @endif
        @if(!empty($files['src']))
            <h6 class="small fw-semibold text-muted text-uppercase mt-3">PHP classes → <span class="mono-sm">{{ $manifest['copies']['src'] ?? '' }}</span></h6>
            @foreach($files['src'] as $file)
                @include('admin.modules._code_file', ['file' => $file])
            @endforeach
        @endif
        @if(empty($files['routes']) && empty($files['src']))
            <div class="text-muted small">This module ships no PHP of its own — it reuses the core clinical controllers.</div>
        @endif
    </div>

    {{-- ── API ──────────────────────────────────────────────────────────── --}}
    <div class="tab-pane fade" id="pane-api">
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card border shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold small"><i class="bi bi-broadcast me-1"></i>Endpoints this module offers</div>
                    <div class="card-body p-2">
                        <table class="table table-sm file-table mb-0">
                            <thead><tr><th>Endpoint</th><th>Method</th><th>Scope</th></tr></thead>
                            <tbody>
                            @forelse($manifest['api']['endpoints'] ?? [] as $ep)
                                <tr>
                                    <td class="mono-sm">/api/modules/{{ strtolower($code) }}/{{ $ep['name'] }}</td>
                                    <td class="mono-sm">{{ $ep['method'] ?? 'GET' }}</td>
                                    <td><span class="scope-pill">{{ $ep['scope'] ?? '—' }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">None.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold small"><i class="bi bi-arrow-down-up me-1"></i>Core endpoints this module consumes</div>
                    <div class="card-body">
                        @forelse($manifest['api']['consumes'] ?? [] as $scope)
                            <span class="scope-pill">{{ $scope }}</span>
                        @empty
                            <span class="text-muted small">None — it does not read core data over the API.</span>
                        @endforelse
                        <p class="text-muted mt-3 mb-0" style="font-size:.72rem">
                            Calls run in-process by default and over authenticated HTTP when
                            <span class="mono-sm">MODULES_API_DRIVER=http</span> — same endpoints, same payloads.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function copyBlock(btn) {
    const pre = btn.closest('.code-body').querySelector('.iop-code');
    navigator.clipboard.writeText(pre.innerText).then(() => {
        btn.innerHTML = '<i class="bi bi-check-lg"></i>';
        setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard"></i>'; }, 1500);
    });
}
function copyKey(btn) {
    navigator.clipboard.writeText(document.getElementById('new-key').textContent.trim()).then(() => {
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Copied';
        setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy key'; }, 2000);
    });
}
</script>
@endpush

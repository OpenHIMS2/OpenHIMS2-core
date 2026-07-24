@extends('layouts.admin')
@section('title', 'Modules')

@push('styles')
<style>
    .module-card { transition: box-shadow .15s ease; }
    .module-card:hover { box-shadow: 0 .35rem 1rem rgba(0,0,0,.08) !important; }
    .status-chip { font-size:.65rem; border-radius:.25rem; padding:.15rem .45rem; font-weight:600; }
    .chip-core      { color:#1e40af; background:#dbeafe; border:1px solid #bfdbfe; }
    .chip-enabled   { color:#166534; background:#dcfce7; border:1px solid #bbf7d0; }
    .chip-disabled  { color:#92400e; background:#fef3c7; border:1px solid #fde68a; }
    .chip-available { color:#475569; background:#f1f5f9; border:1px solid #e2e8f0; }
    .cap-pill {
        font-size:.62rem; background:#eef2ff; color:#4338ca;
        border:1px solid #c7d2fe; border-radius:.25rem; padding:.05rem .3rem;
        white-space:nowrap; display:inline-block; margin:.05rem;
    }
    .mono-sm { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.74rem; }
</style>
@endpush

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0"><i class="bi bi-puzzle-fill me-2 text-primary"></i>Modules</h4>
    <span class="text-muted small">Core <span class="mono-sm">v{{ $coreVersion }}</span></span>
</div>

@if(session('success'))
    <div class="alert alert-success py-2 small">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
@endif

<p class="text-muted small mb-4">
    A module is an installable unit template: its blades, database tables, terminology boxes and
    routes ship as a package under <span class="mono-sm">modules/</span> and are copied into the
    application when installed. Open a card to read the full code an install will execute.
    Disabling a module hides it everywhere but keeps its files, tables and data.
</p>

<div class="row g-3">

    {{-- ── The GMC core — always present, not installable ─────────────────── --}}
    <div class="col-md-6 col-xl-4">
        <div class="card border shadow-sm h-100 module-card">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-heart-pulse-fill text-primary" style="font-size:1.4rem"></i>
                        <div>
                            <div class="fw-semibold">General Medical Clinic</div>
                            <div class="text-muted mono-sm">GMC · v{{ $coreVersion }}</div>
                        </div>
                    </div>
                    <span class="status-chip chip-core">CORE</span>
                </div>
                <p class="small text-muted mb-2">
                    The heart of the system — patients, queue, visit notes, prescribing, drug
                    dictionary, terminology and the FHIR API. Always installed; modules build on it.
                </p>
                <div class="mb-3">
                    <span class="cap-pill">queue</span>
                    <span class="cap-pill">prescribing</span>
                    <span class="cap-pill">bp_trends</span>
                    <span class="cap-pill">inv_charts</span>
                </div>
                <div class="mt-auto text-muted" style="font-size:.72rem">
                    <i class="bi bi-lock-fill me-1"></i>Core cannot be disabled or uninstalled.
                </div>
            </div>
        </div>
    </div>

    {{-- ── Installable module packages ────────────────────────────────────── --}}
    @forelse($modules as $entry)
    <div class="col-md-6 col-xl-4">
        <div class="card border shadow-sm h-100 module-card">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi {{ [
                            'gp'     => 'bi-capsule-pill text-success',
                            'dc'     => 'bi-emoji-smile text-info',
                            'gi'     => 'bi-hospital text-danger',
                            'ortho'  => 'bi-bandaid text-warning',
                            'office' => 'bi-briefcase text-secondary',
                        ][strtolower($entry['code'])] ?? 'bi-puzzle text-secondary' }}" style="font-size:1.4rem"></i>
                        <div>
                            <div class="fw-semibold">{{ $entry['name'] }}</div>
                            <div class="text-muted mono-sm">{{ strtoupper($entry['code']) }} · v{{ $entry['version'] }}</div>
                        </div>
                    </div>
                    @if($entry['status'] === 'enabled')
                        <span class="status-chip chip-enabled">INSTALLED</span>
                    @elseif($entry['status'] === 'disabled')
                        <span class="status-chip chip-disabled">DISABLED</span>
                    @else
                        <span class="status-chip chip-available">NOT INSTALLED</span>
                    @endif
                </div>

                <p class="small text-muted mb-2">{{ $entry['description'] ?: 'No description.' }}</p>

                <div class="mb-2">
                    @foreach($entry['manifest']['unit_template']['capabilities'] ?? [] as $cap)
                        <span class="cap-pill">{{ $cap }}</span>
                    @endforeach
                </div>

                @if($entry['version_drift'])
                    <div class="small text-warning mb-2">
                        <i class="bi bi-arrow-up-circle me-1"></i>
                        Package v{{ $entry['manifest']['version'] }} available (installed v{{ $entry['installed_version'] }}) — reinstall to update.
                    </div>
                @endif
                @if($entry['missing_package'])
                    <div class="small text-danger mb-2">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Installed, but the package folder is missing from <span class="mono-sm">modules/</span>.
                    </div>
                @endif

                <div class="mt-auto d-flex gap-2 pt-2">
                    <a href="{{ route('admin.modules.show', $entry['code']) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-code-slash me-1"></i>Details &amp; code
                    </a>

                    @if($entry['status'] === 'available')
                        <form method="POST" action="{{ route('admin.modules.install', $entry['code']) }}" class="d-inline">
                            @csrf
                            <button type="button" class="btn btn-sm btn-primary"
                                    data-name="{{ $entry['name'] }}"
                                    onclick="confirmDialog({
                                        title: 'Install module',
                                        body: 'Install &quot;' + this.dataset.name + '&quot;? This will copy the module\'s files into the application and run its database migrations. No composer step is required. The module is installed switched OFF — press Enable afterwards to activate it.',
                                        confirmText: 'Install',
                                        confirmClass: 'btn-primary',
                                        icon: 'bi-box-arrow-in-down text-primary'
                                    }, () => this.closest('form').submit())">
                                <i class="bi bi-box-arrow-in-down me-1"></i>Install
                            </button>
                        </form>
                    @elseif($entry['status'] === 'enabled')
                        <form method="POST" action="{{ route('admin.modules.disable', $entry['code']) }}" class="d-inline">
                            @csrf
                            <button type="button" class="btn btn-sm btn-outline-warning"
                                    data-name="{{ $entry['name'] }}"
                                    onclick="confirmDialog({
                                        title: 'Disable module',
                                        body: 'Disable &quot;' + this.dataset.name + '&quot;? Its pages disappear from clinical use, but every file, table and row of data stays in place.',
                                        confirmText: 'Disable',
                                        confirmClass: 'btn-warning',
                                        icon: 'bi-pause-circle-fill text-warning'
                                    }, () => this.closest('form').submit())">
                                <i class="bi bi-pause-circle me-1"></i>Disable
                            </button>
                        </form>
                    @elseif($entry['status'] === 'disabled')
                        <form method="POST" action="{{ route('admin.modules.enable', $entry['code']) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm btn-success">
                                <i class="bi bi-play-circle me-1"></i>Enable
                            </button>
                        </form>
                    @endif

                    @if(in_array($entry['status'], ['enabled', 'disabled']))
                        <form method="POST" action="{{ route('admin.modules.uninstall', $entry['code']) }}" class="d-inline ms-auto">
                            @csrf
                            <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-name="{{ $entry['name'] }}"
                                    onclick="confirmDialog({
                                        title: 'Uninstall module',
                                        body: 'Uninstall &quot;' + this.dataset.name + '&quot;? This removes EVERYTHING the module installed: its database tables (data permanently lost), its blades, routes and code, its templates — and every unit built on its template, together with those units\' views, assignments and queue records. Patients themselves are kept. The package stays on disk, so Install rebuilds it as a fresh, empty module.',
                                        confirmText: 'Uninstall',
                                        confirmClass: 'btn-danger',
                                        icon: 'bi-trash3-fill text-danger'
                                    }, () => this.closest('form').submit())">
                                <i class="bi bi-trash3 me-1"></i>Uninstall
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card border shadow-sm">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-box" style="font-size:2rem"></i>
                <p class="mb-0 mt-2 small">No module packages found under <span class="mono-sm">modules/</span>.</p>
            </div>
        </div>
    </div>
    @endforelse
</div>

@endsection

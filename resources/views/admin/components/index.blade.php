@extends('layouts.admin')
@section('title', 'Components')

@push('styles')
<style>
    .comp-card { transition: box-shadow .15s ease; }
    .comp-card:hover { box-shadow: 0 .35rem 1rem rgba(0,0,0,.08) !important; }
    .comp-icon {
        width:2.4rem; height:2.4rem; border-radius:.55rem; flex-shrink:0;
        display:inline-flex; align-items:center; justify-content:center; font-size:1.15rem;
    }
    .status-chip { font-size:.65rem; border-radius:.25rem; padding:.15rem .45rem; font-weight:600; }
    .chip-enabled  { color:#166534; background:#dcfce7; border:1px solid #bbf7d0; }
    .chip-disabled { color:#92400e; background:#fef3c7; border:1px solid #fde68a; }
    .chip-core     { color:#1e40af; background:#dbeafe; border:1px solid #bfdbfe; }
    .dep-pill {
        font-size:.62rem; background:#f1f5f9; color:#475569;
        border:1px solid #e2e8f0; border-radius:.25rem; padding:.05rem .3rem;
        white-space:nowrap; display:inline-block; margin:.05rem;
    }
    .mono-sm { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.74rem; }
    .group-head { font-size:.7rem; font-weight:700; text-transform:uppercase;
                  letter-spacing:.08em; color:#94a3b8; }
</style>
@endpush

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0"><i class="bi bi-boxes me-2 text-primary"></i>Components</h4>
    <form method="POST" action="{{ route('admin.components.sync') }}">
        @csrf
        <button class="btn btn-sm btn-outline-primary">
            <i class="bi bi-arrow-repeat me-1"></i>Rescan blades
        </button>
    </form>
</div>

@if(session('success'))
    <div class="alert alert-success py-2 small">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
@endif

<p class="text-muted small mb-4">
    A component is a reusable clinical block a view calls by short code instead of
    reimplementing — <span class="mono-sm">&lt;x-ohims.blood-pressure /&gt;</span> renders the same
    capture form, chart and reading table everywhere it appears. Open a card to read what it does,
    the props it takes, and every view that already uses it. Usage is <em>discovered</em>, not
    declared: <span class="mono-sm">Rescan blades</span> re-reads the views and rebuilds the list,
    so it cannot drift from the code.
</p>

@forelse($groups as $group => $rows)
<div class="group-head mb-2 mt-3">{{ \Illuminate\Support\Str::headline($group) }}</div>
<div class="row g-3">
    @foreach($rows as $component)
    <div class="col-md-6 col-xl-4">
        <div class="card border shadow-sm h-100 comp-card {{ $component->isEnabled() ? '' : 'opacity-75' }}">
            <div class="card-body d-flex flex-column">

                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="comp-icon"
                              style="background:{{ $component->accent }}1a;color:{{ $component->accent }};">
                            <i class="bi {{ $component->icon }}"></i>
                        </span>
                        <div>
                            <div class="fw-semibold">{{ $component->name }}</div>
                            <div class="text-muted mono-sm">{{ $component->code }} · v{{ $component->version }}</div>
                        </div>
                    </div>
                    @if($component->isEnabled())
                        <span class="status-chip chip-enabled">ENABLED</span>
                    @else
                        <span class="status-chip chip-disabled">DISABLED</span>
                    @endif
                </div>

                <p class="small text-muted mb-2">
                    {{ \Illuminate\Support\Str::limit($component->description, 190) }}
                </p>

                <div class="mb-2">
                    <span class="mono-sm text-secondary">&lt;{{ $component->tag() }} /&gt;</span>
                </div>

                @if($component->requires)
                <div class="mb-2">
                    <span class="text-muted" style="font-size:.68rem;">Requires</span>
                    @foreach($component->requires as $req)
                        <span class="dep-pill">{{ $req }}</span>
                    @endforeach
                </div>
                @endif

                <div class="mt-auto pt-2 d-flex align-items-center justify-content-between border-top">
                    <div class="text-muted" style="font-size:.72rem;">
                        @if($component->isCore())
                            <span class="status-chip chip-core">CORE</span>
                        @else
                            <i class="bi bi-puzzle me-1"></i>{{ $component->ownerName() }}
                        @endif
                        <span class="ms-2">
                            <i class="bi bi-diagram-2 me-1"></i>{{ $usageCount[$component->id] ?? 0 }} uses
                        </span>
                    </div>
                    <a href="{{ route('admin.components.show', $component->code) }}"
                       class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.75rem;">
                        Open <i class="bi bi-chevron-right"></i>
                    </a>
                </div>

            </div>
        </div>
    </div>
    @endforeach
</div>
@empty
<div class="card border shadow-sm">
    <div class="card-body text-center py-5 text-muted">
        <i class="bi bi-boxes" style="font-size:3rem;opacity:.12;"></i>
        <p class="mt-3 mb-1 fw-medium">No components registered yet</p>
        <p class="small mb-3">
            The catalogue is built from <span class="mono-sm">config/components.php</span> and each
            installed module's manifest.
        </p>
        <form method="POST" action="{{ route('admin.components.sync') }}">
            @csrf
            <button class="btn btn-sm btn-primary">
                <i class="bi bi-arrow-repeat me-1"></i>Sync catalogue
            </button>
        </form>
    </div>
</div>
@endforelse

@endsection

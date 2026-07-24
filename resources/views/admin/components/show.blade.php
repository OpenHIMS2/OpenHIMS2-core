@extends('layouts.admin')
@section('title', $component->name)

@push('styles')
<style>
    .comp-hero-icon {
        width:3rem; height:3rem; border-radius:.65rem; flex-shrink:0;
        display:inline-flex; align-items:center; justify-content:center; font-size:1.4rem;
    }
    .status-chip { font-size:.65rem; border-radius:.25rem; padding:.15rem .45rem; font-weight:600; }
    .chip-enabled  { color:#166534; background:#dcfce7; border:1px solid #bbf7d0; }
    .chip-disabled { color:#92400e; background:#fef3c7; border:1px solid #fde68a; }
    .chip-core     { color:#1e40af; background:#dbeafe; border:1px solid #bfdbfe; }
    .mono-sm { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.74rem; }
    .lbl { font-size:.66rem; text-transform:uppercase; letter-spacing:.07em;
           color:#94a3b8; font-weight:700; margin-bottom:.3rem; }
    .usage-table th { background:#f8fafc; font-size:.7rem; text-transform:uppercase;
                      letter-spacing:.04em; color:#64748b; white-space:nowrap; }
    .usage-table td { font-size:.8rem; vertical-align:middle; }
    .code-block {
        background:#0f172a; color:#e2e8f0; border-radius:.5rem; padding:1rem;
        font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
        font-size:.75rem; line-height:1.6; overflow:auto; max-height:34rem;
        white-space:pre; margin:0;
    }
    .req-yes { color:#dc2626; font-weight:700; }
</style>
@endpush

@section('content')

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="{{ route('admin.components.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i>
    </a>
    <span class="comp-hero-icon"
          style="background:{{ $component->accent }}1a;color:{{ $component->accent }};">
        <i class="bi {{ $component->icon }}"></i>
    </span>
    <div>
        <h4 class="fw-bold mb-0">{{ $component->name }}</h4>
        <div class="text-muted mono-sm">
            {{ $component->code }} · v{{ $component->version }} ·
            {{ $component->isCore() ? 'GMC Core' : $component->ownerName() }}
        </div>
    </div>
    <div class="ms-auto d-flex align-items-center gap-2">
        @if($component->isEnabled())
            <span class="status-chip chip-enabled">ENABLED</span>
            <form method="POST" action="{{ route('admin.components.disable', $component->code) }}">
                @csrf
                <button class="btn btn-sm btn-outline-warning">Disable</button>
            </form>
        @else
            <span class="status-chip chip-disabled">DISABLED</span>
            <form method="POST" action="{{ route('admin.components.enable', $component->code) }}">
                @csrf
                <button class="btn btn-sm btn-outline-success">Enable</button>
            </form>
        @endif
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success py-2 small">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
@endif

@unless($component->isEnabled())
<div class="alert alert-warning py-2 small">
    <i class="bi bi-exclamation-triangle-fill me-1"></i>
    This component is switched off. Its {{ $usages->count() }} call
    {{ \Illuminate\Support\Str::plural('site', $usages->count()) }} render nothing until it is
    enabled again — the tags are still in the blades.
</div>
@endunless

<div class="row g-3 mb-3">

    {{-- ── What it is ─────────────────────────────────────────────────────── --}}
    <div class="col-lg-8">
        <div class="card border shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-2">
                <span class="fw-semibold small"><i class="bi bi-info-circle me-2 text-primary"></i>What it does</span>
            </div>
            <div class="card-body">
                <p class="mb-3" style="font-size:.88rem;">{{ $component->description }}</p>

                <div class="lbl">Call it with</div>
                <pre class="code-block mb-3">&lt;{{ $component->tag() }}
@foreach($component->props ?? [] as $prop)
    {{ str_pad(($prop['required'] ?? false ? ':' : '') . \Illuminate\Support\Str::kebab($prop['name']), 18) }}="…"  {{ ($prop['required'] ?? false) ? '(required)' : '' }}
@endforeach
/&gt;</pre>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="lbl">Blade</div>
                        <span class="mono-sm">resources/views/{{ str_replace('.', '/', $component->view) }}.blade.php</span>
                    </div>
                    <div class="col-sm-6">
                        <div class="lbl">Owner</div>
                        @if($component->isCore())
                            <span class="status-chip chip-core">GMC CORE</span>
                            <span class="text-muted ms-1" style="font-size:.75rem;">declared in config/components.php</span>
                        @else
                            <span class="mono-sm">{{ $component->ownerName() }}</span>
                            <span class="text-muted ms-1" style="font-size:.75rem;">from its module manifest</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Dependencies & wiring ──────────────────────────────────────────── --}}
    <div class="col-lg-4">
        <div class="card border shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-2">
                <span class="fw-semibold small"><i class="bi bi-diagram-3 me-2 text-primary"></i>Wiring</span>
            </div>
            <div class="card-body">

                <div class="lbl">Requires</div>
                @forelse($dependencies as $dep)
                    <a href="{{ route('admin.components.show', $dep->code) }}"
                       class="badge text-decoration-none mb-1"
                       style="background:{{ $dep->accent }}1a;color:{{ $dep->accent }};border:1px solid {{ $dep->accent }}33;">
                        <i class="bi {{ $dep->icon }} me-1"></i>{{ $dep->name }}
                    </a>
                @empty
                    <div class="text-muted small mb-2">Nothing — this is a root component.</div>
                @endforelse

                <div class="lbl mt-3">Required by</div>
                @forelse($dependents as $dep)
                    <a href="{{ route('admin.components.show', $dep->code) }}"
                       class="badge text-decoration-none mb-1"
                       style="background:{{ $dep->accent }}1a;color:{{ $dep->accent }};border:1px solid {{ $dep->accent }}33;">
                        <i class="bi {{ $dep->icon }} me-1"></i>{{ $dep->name }}
                    </a>
                @empty
                    <div class="text-muted small mb-2">Nothing depends on it.</div>
                @endforelse

                @if($component->capabilities)
                <div class="lbl mt-3">Unit capabilities</div>
                @foreach($component->capabilities as $cap)
                    <span class="badge bg-light text-secondary border">{{ $cap }}</span>
                @endforeach
                @endif

                @if($component->routes)
                <div class="lbl mt-3">Named routes it calls</div>
                @foreach($component->routes as $r)
                    <div class="mono-sm text-secondary">{{ $r }}</div>
                @endforeach
                @endif

            </div>
        </div>
    </div>
</div>

{{-- ── Props ──────────────────────────────────────────────────────────────── --}}
@if($component->props)
<div class="card border shadow-sm mb-3">
    <div class="card-header bg-white border-bottom py-2">
        <span class="fw-semibold small"><i class="bi bi-sliders me-2 text-primary"></i>Props</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 usage-table">
            <thead>
                <tr>
                    <th class="ps-3">Prop</th>
                    <th>Type</th>
                    <th>Required</th>
                    <th>Meaning</th>
                </tr>
            </thead>
            <tbody>
                @foreach($component->props as $prop)
                <tr>
                    <td class="ps-3 mono-sm fw-semibold">{{ \Illuminate\Support\Str::kebab($prop['name']) }}</td>
                    <td class="mono-sm text-muted">{{ $prop['type'] ?? 'mixed' }}</td>
                    <td>
                        @if($prop['required'] ?? false)
                            <span class="req-yes">yes</span>
                        @else
                            <span class="text-muted">no</span>
                        @endif
                    </td>
                    <td class="text-secondary">{{ $prop['description'] ?? '' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- ── Where it is used ───────────────────────────────────────────────────── --}}
<div class="card border shadow-sm mb-3">
    <div class="card-header bg-white border-bottom py-2 d-flex align-items-center justify-content-between">
        <span class="fw-semibold small">
            <i class="bi bi-diagram-2 me-2 text-primary"></i>Where it is used
        </span>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
            {{ $usages->count() }} call {{ \Illuminate\Support\Str::plural('site', $usages->count()) }}
        </span>
    </div>

    @if($usages->isEmpty())
        <div class="card-body text-center py-4 text-muted">
            <i class="bi bi-search" style="font-size:2rem;opacity:.12;"></i>
            <p class="mt-2 mb-1 small">No call sites found in the blades.</p>
            <p class="mb-0" style="font-size:.75rem;">
                Add <span class="mono-sm">&lt;{{ $component->tag() }} /&gt;</span> to a view, then press
                <em>Rescan blades</em> on the components page.
            </p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0 usage-table">
                <thead>
                    <tr>
                        <th class="ps-3" style="width:3.5rem;">ID</th>
                        <th>Module</th>
                        <th>View</th>
                        @if($component->code === 'TERM-BOX')
                            <th>Input box</th>
                            <th>Terminology table</th>
                        @endif
                        <th>Short code</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($usages as $usage)
                    <tr>
                        <td class="ps-3 text-muted mono-sm">{{ $usage->id }}</td>
                        <td>
                            @if($usage->module_code === 'core')
                                <span class="status-chip chip-core">CORE</span>
                            @else
                                <span class="badge bg-light text-secondary border">
                                    <i class="bi bi-puzzle me-1"></i>{{ $usage->module_name }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-medium">{{ $usage->view_name }}</div>
                            <div class="mono-sm text-muted">
                                {{ $usage->blade_path }}@if($usage->source_line):{{ $usage->source_line }}@endif
                            </div>
                        </td>
                        @if($component->code === 'TERM-BOX')
                            <td>{{ $usage->box_label ?? '—' }}</td>
                            <td>
                                @if($usage->terminology_category)
                                    @php $cat = $categories[$usage->terminology_category] ?? null; @endphp
                                    <div class="mono-sm">{{ $usage->terminology_category }}</div>
                                    @if($cat)
                                        <div class="text-muted" style="font-size:.7rem;">
                                            {{ $cat->name }}
                                            @if($cat->code_system)
                                                · <span class="badge bg-info-subtle text-info border border-info-subtle"
                                                        style="font-size:.6rem;">{{ $cat->code_system }}</span>
                                            @else
                                                · <span class="text-muted">free text</span>
                                            @endif
                                        </div>
                                    @else
                                        <div class="text-danger" style="font-size:.7rem;">
                                            <i class="bi bi-exclamation-triangle me-1"></i>no such box
                                        </div>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                        @endif
                        <td><span class="mono-sm fw-semibold">{{ $usage->short_code }}</span></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- ── Source ─────────────────────────────────────────────────────────────── --}}
@if($source)
<div class="card border shadow-sm">
    <div class="card-header bg-white border-bottom py-2 d-flex align-items-center justify-content-between">
        <span class="fw-semibold small"><i class="bi bi-code-slash me-2 text-primary"></i>Source</span>
        <span class="mono-sm text-muted">{{ str_replace('.', '/', $component->view) }}.blade.php</span>
    </div>
    <div class="card-body">
        <pre class="code-block">{{ $source }}</pre>
    </div>
</div>
@endif

@endsection

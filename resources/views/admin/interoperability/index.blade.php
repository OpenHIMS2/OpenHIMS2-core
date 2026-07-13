@extends('layouts.admin')
@section('title', 'Interoperability')

@push('styles')
<style>
    .iop-code {
        font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
        font-size:.78rem; background:#0f172a; color:#e2e8f0;
        border-radius:.4rem; padding:.75rem .9rem; overflow-x:auto; white-space:pre;
    }
    .iop-code .c { color:#64748b; }   /* comment */
    .iop-code .s { color:#86efac; }   /* string  */
    .iop-code .k { color:#93c5fd; }   /* keyword */
    .mono-sm { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.74rem; }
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
    .status-active  { color:#166534; background:#dcfce7; border:1px solid #bbf7d0; }
    .status-revoked { color:#991b1b; background:#fee2e2; border:1px solid #fecaca; }
    .status-expired { color:#92400e; background:#fef3c7; border:1px solid #fde68a; }
    .status-badge   { font-size:.65rem; border-radius:.25rem; padding:.1rem .35rem; }
    .res-table td, .res-table th { font-size:.8rem; vertical-align:top; }
    .coverage-bar { height:6px; border-radius:3px; background:#e5e7eb; overflow:hidden; }
    .coverage-bar > div { height:100%; background:#16a34a; }
</style>
@endpush

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">
        <i class="bi bi-diagram-3-fill me-2 text-primary"></i>Interoperability
    </h4>
    <span class="text-muted small">
        FHIR R4 &bull; <span class="mono-sm">{{ $baseUrl }}</span>
    </span>
</div>

{{-- ── One-time key reveal ───────────────────────────────────────────────── --}}
@if(session('new_api_key'))
<div class="alert border-0 shadow-sm mb-3" style="background:#f0fdf4;border:1px solid #bbf7d0!important">
    <div class="d-flex align-items-center gap-2 mb-2">
        <i class="bi bi-key-fill text-success"></i>
        <strong class="small">Your new API key — copy it now</strong>
    </div>
    <div class="key-reveal mb-2" id="new-key">{{ session('new_api_key') }}</div>
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-success" onclick="copyKey(this)">
            <i class="bi bi-clipboard me-1"></i>Copy key
        </button>
        <span class="text-muted" style="font-size:.72rem">
            Only a hash is stored, so this cannot be shown again. If it is lost, issue a new key and revoke this one.
        </span>
    </div>
</div>
@endif

@if(session('success'))
<div class="alert alert-success py-2 small">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="alert alert-danger py-2 small">{{ session('error') }}</div>
@endif
@if($errors->any())
<div class="alert alert-danger py-2 small">
    @foreach($errors->all() as $e)<div><i class="bi bi-dot"></i>{{ $e }}</div>@endforeach
</div>
@endif

{{-- ── Coding coverage ───────────────────────────────────────────────────── --}}
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border shadow-sm h-100">
            <div class="card-body py-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold"><i class="bi bi-capsule me-1 text-success"></i>Drugs coded to RxNorm</span>
                    <span class="small text-muted">{{ $coverage['drugs']['coded'] }} / {{ $coverage['drugs']['total'] }}</span>
                </div>
                <div class="coverage-bar"><div style="width:{{ $coverage['drugs']['pct'] }}%"></div></div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border shadow-sm h-100">
            <div class="card-body py-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold"><i class="bi bi-journal-medical me-1 text-primary"></i>Terms coded (ICD-10 / LOINC)</span>
                    <span class="small text-muted">{{ $coverage['terms']['coded'] }} / {{ $coverage['terms']['total'] }}</span>
                </div>
                <div class="coverage-bar"><div style="width:{{ $coverage['terms']['pct'] }}%"></div></div>
            </div>
        </div>
    </div>
</div>

@if($coverage['drugs']['total'] === 0 || $coverage['drugs']['pct'] < 50)
<div class="alert border-0 py-2 small mb-4" style="background:#fefce8;border:1px solid #fef08a!important">
    <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i>
    A FHIR API over uncoded free text interoperates with nothing — the receiving system gets
    words it cannot match. Map drugs in <a href="{{ route('admin.drugs.index') }}">Drugs Management</a>
    and terms in <a href="{{ route('admin.terminology.index') }}">Terminology Management</a> before
    going live with an integration.
</div>
@endif

{{-- ── Tabs ──────────────────────────────────────────────────────────────── --}}
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#keys-pane" type="button">
            <i class="bi bi-key me-1"></i>API Keys
            <span class="badge bg-secondary ms-1">{{ $keys->count() }}</span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#endpoints-pane" type="button">
            <i class="bi bi-hdd-network me-1"></i>FHIR Endpoints
            <span class="badge bg-secondary ms-1">{{ count($resources) }}</span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#guide-pane" type="button">
            <i class="bi bi-book me-1"></i>Integration Guide
        </button>
    </li>
</ul>

<div class="tab-content">

    {{-- ═══ Tab 1: API keys ═══════════════════════════════════════════════ --}}
    <div class="tab-pane fade show active" id="keys-pane" role="tabpanel">

        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-f8 py-2">
                <span class="fw-semibold small"><i class="bi bi-plus-circle me-1 text-success"></i>Issue a new API key</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.interoperability.keys.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label form-label-sm fw-semibold small">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-sm"
                                   placeholder="e.g. OpenMRS bridge — Kandy" maxlength="120" required
                                   value="{{ old('name') }}">
                            <div class="form-text" style="font-size:.7rem">Name the system that will use it, so a key can be revoked without guesswork.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label form-label-sm fw-semibold small">Institution <span class="text-muted fw-normal">(optional)</span></label>
                            <select name="institution_id" class="form-select form-select-sm">
                                <option value="">Any — all institutions</option>
                                @foreach($institutions as $inst)
                                    <option value="{{ $inst->id }}" @selected(old('institution_id') == $inst->id)>{{ $inst->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text" style="font-size:.7rem">Recorded against the key for audit.</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm fw-semibold small">Expires <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="date" name="expires_at" class="form-control form-control-sm" value="{{ old('expires_at') }}">
                            <div class="form-text" style="font-size:.7rem">Blank = never expires.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label form-label-sm fw-semibold small">
                                Scopes <span class="text-danger">*</span>
                                <button type="button" class="btn btn-link btn-sm p-0 ms-1" style="font-size:.7rem" onclick="toggleAllScopes()">select all</button>
                            </label>
                            <div class="row row-cols-1 row-cols-md-3 g-1">
                                @foreach($scopes as $scope => $label)
                                <div class="col">
                                    <div class="form-check">
                                        <input class="form-check-input scope-cb" type="checkbox"
                                               name="scopes[]" value="{{ $scope }}" id="scope-{{ $loop->index }}"
                                               @checked(in_array($scope, old('scopes', [])))>
                                        <label class="form-check-label small" for="scope-{{ $loop->index }}">
                                            {{ $label }}
                                            <div class="mono-sm text-muted">{{ $scope }}</div>
                                        </label>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            <div class="form-text" style="font-size:.7rem">
                                Grant only what the integration needs — an appointment bridge has no business reading prescriptions.
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="bi bi-key me-1"></i>Generate key
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Existing keys --}}
        <div class="card border shadow-sm">
            <div class="card-header bg-f8 py-2">
                <span class="fw-semibold small"><i class="bi bi-list-ul me-1"></i>Issued keys</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle res-table">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Key</th>
                            <th>Scopes</th>
                            <th>Last used</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($keys as $key)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $key->name }}</div>
                                <div class="text-muted" style="font-size:.7rem">
                                    {{ $key->institution?->name ?? 'All institutions' }}
                                    @if($key->creator) &bull; by {{ $key->creator->name }} @endif
                                </div>
                            </td>
                            <td class="mono-sm text-muted">{{ $key->key_prefix }}_&hellip;</td>
                            <td style="max-width:260px">
                                @foreach($key->scopes as $s)
                                    <span class="scope-pill">{{ $s }}</span>
                                @endforeach
                            </td>
                            <td class="small text-muted">
                                {{ $key->last_used_at?->diffForHumans() ?? 'never' }}
                                @if($key->expires_at)
                                    <div style="font-size:.68rem">expires {{ $key->expires_at->toDateString() }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="status-badge status-{{ $key->status() }}">{{ $key->status() }}</span>
                            </td>
                            <td class="text-end">
                                @if(!$key->isRevoked())
                                <form method="POST" action="{{ route('admin.interoperability.keys.revoke', $key) }}" class="d-inline">
                                    @csrf
                                    <button type="button" class="btn btn-outline-warning btn-sm py-0 px-1"
                                            title="Revoke"
                                            data-name="{{ $key->name }}"
                                            onclick="confirmDialog({
                                                title:'Revoke API Key',
                                                body:'Revoke &quot;' + this.dataset.name + '&quot;? Any system using it will immediately be refused.',
                                                confirmText:'Revoke',
                                                confirmClass:'btn-warning',
                                                icon:'bi-slash-circle-fill text-warning'
                                            }, () => this.closest('form').submit())">
                                        <i class="bi bi-slash-circle" style="font-size:.75rem"></i>
                                    </button>
                                </form>
                                @endif
                                <form method="POST" action="{{ route('admin.interoperability.keys.destroy', $key) }}" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-1"
                                            title="Delete"
                                            data-name="{{ $key->name }}"
                                            onclick="confirmDialog({
                                                title:'Delete API Key',
                                                body:'Delete &quot;' + this.dataset.name + '&quot;? Revoking is usually better — a deleted key leaves no audit trail.',
                                                confirmText:'Delete',
                                                confirmClass:'btn-danger',
                                                icon:'bi-trash3-fill text-danger'
                                            }, () => this.closest('form').submit())">
                                        <i class="bi bi-trash3" style="font-size:.75rem"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-muted fst-italic small py-3 text-center">
                            No API keys yet. Issue one above to let another system connect.
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ═══ Tab 2: Endpoints ══════════════════════════════════════════════ --}}
    <div class="tab-pane fade" id="endpoints-pane" role="tabpanel">

        <div class="alert border-0 py-2 small mb-3" style="background:#eff6ff;border:1px solid #bfdbfe!important">
            <i class="bi bi-info-circle-fill me-2 text-primary"></i>
            <strong>Read-only.</strong> This API exposes what OpenHIMS holds; it does not accept records
            from outside. Writing would need patient-matching and merge rules that do not exist yet, and a
            half-built write path is worse than none.
        </div>

        <div class="card border shadow-sm mb-3">
            <div class="card-header bg-f8 py-2 d-flex justify-content-between align-items-center">
                <span class="fw-semibold small"><i class="bi bi-broadcast me-1 text-success"></i>Service discovery</span>
                <span class="badge bg-success" style="font-size:.62rem">no key required</span>
            </div>
            <div class="card-body py-2">
                <div class="mono-sm mb-1"><span class="badge bg-primary">GET</span> {{ $baseUrl }}/metadata</div>
                <div class="text-muted" style="font-size:.75rem">
                    The FHIR CapabilityStatement — every resource, search parameter and operation this
                    server supports. Point your client here first; it needs no key because it discloses no
                    patient data.
                </div>
            </div>
        </div>

        @foreach($resources as $type => $res)
        <div class="card border shadow-sm mb-2">
            <div class="card-body py-2">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div style="min-width:0;flex:1">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="fw-semibold small">{{ $type }}</span>
                            <span class="scope-pill">{{ $res['scope'] }}</span>
                            <span class="text-muted mono-sm">← {{ $res['source'] }}</span>
                        </div>
                        <div class="text-muted mb-2" style="font-size:.75rem">{{ $res['description'] }}</div>

                        <div class="mono-sm">
                            <div><span class="badge bg-primary">GET</span> {{ $baseUrl }}/{{ $type }}</div>
                            @if(!in_array($type, ['Condition','Observation','AllergyIntolerance','Medication']))
                            <div><span class="badge bg-primary">GET</span> {{ $baseUrl }}/{{ $type }}/{id}</div>
                            @endif
                            @foreach($res['operations'] ?? [] as $op => $desc)
                            <div><span class="badge bg-info text-dark">GET</span> {{ $baseUrl }}/{{ $type }}/{id}/{{ $op }}</div>
                            <div class="text-muted ms-4" style="font-size:.72rem;font-family:inherit">{{ $desc }}</div>
                            @endforeach
                        </div>
                    </div>

                    <div style="min-width:170px">
                        <div class="text-muted mb-1" style="font-size:.68rem;text-transform:uppercase">Search params</div>
                        @forelse($res['search'] ?? [] as $param => $ptype)
                            <span class="scope-pill">{{ $param }}<span class="text-muted">:{{ $ptype }}</span></span>
                        @empty
                            <span class="text-muted" style="font-size:.72rem">none</span>
                        @endforelse
                        <div class="mt-1">
                            <span class="scope-pill">_count<span class="text-muted">:number</span></span>
                            <span class="scope-pill">page<span class="text-muted">:number</span></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ═══ Tab 3: Integration guide ══════════════════════════════════════ --}}
    <div class="tab-pane fade" id="guide-pane" role="tabpanel">
        @include('admin.interoperability._guide', ['baseUrl' => $baseUrl])
    </div>

</div>
@endsection

@push('scripts')
<script>
function copyKey(btn) {
    navigator.clipboard.writeText(document.getElementById('new-key').textContent.trim()).then(() => {
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Copied';
        setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy key'; }, 2000);
    });
}

function toggleAllScopes() {
    const boxes = document.querySelectorAll('.scope-cb');
    const allOn = Array.from(boxes).every(b => b.checked);
    boxes.forEach(b => b.checked = !allOn);
}

function copyBlock(btn) {
    const pre = btn.closest('.card, .mb-3').querySelector('.iop-code');
    navigator.clipboard.writeText(pre.innerText).then(() => {
        btn.innerHTML = '<i class="bi bi-check-lg"></i>';
        setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard"></i>'; }, 1500);
    });
}
</script>
@endpush

{{-- AJAX partial: one page of the surgery register for the active type tab. --}}
<div id="case-counts" data-counts='@json($counts)' hidden></div>

{{-- ── Phone view: tappable cards ───────────────────────────────────────────── --}}
<div class="case-cards d-md-none">
@forelse($cases as $case)
    @php $done = $case->surgery_done; @endphp
    <a class="case-card {{ $done ? 'is-done' : '' }}"
       href="{{ route('clinical.ortho.case', [$unitView->id, $case->id]) }}">
        <div class="cc-top">
            <span class="cc-regno font-monospace">
                {{ $case->reg_no }}
                @if($case->is_priority)<span class="badge bg-danger ms-1" style="font-size:.58rem;">PRIORITY</span>@endif
            </span>
            <span class="badge rounded-pill {{ $done ? 'badge-done' : 'badge-pending' }}">
                <i class="bi {{ $done ? 'bi-check-circle-fill' : 'bi-hourglass-split' }} me-1"></i>
                {{ $done ? 'Done' : 'Pending' }}
            </span>
        </div>
        <div class="cc-name">{{ $case->patient->name }}</div>
        <div class="cc-meta">
            <span class="side-badge side-{{ $case->side }}">{{ strtoupper(substr($case->side, 0, 1)) }}</span>
            <span>{{ ucfirst($case->side) }}</span>
            <span>&middot;</span>
            <span>{{ $case->patient->computed_age ?? '—' }} / {{ ucfirst(substr($case->patient->gender, 0, 1)) }}</span>
            <span>&middot;</span>
            <span class="font-monospace">{{ $case->patient->phn ?? $case->patient->nic ?? $case->clinic_no ?? '—' }}</span>
        </div>
        @php $remarks = $case->remarks(); @endphp
        @if($remarks)
            <div class="cc-remarks">
                @foreach($remarks as $r)
                    <span class="remark-flag"><i class="bi bi-exclamation-triangle-fill"></i>{{ $r }}</span>
                @endforeach
            </div>
        @endif
    </a>
@empty
    <div class="text-center text-muted py-5">
        <i class="bi bi-clipboard-x d-block mb-2" style="font-size:1.6rem;opacity:.4;"></i>
        No {{ $type }} cases match this view.
    </div>
@endforelse
</div>

{{-- ── Desktop view: full register table ────────────────────────────────────── --}}
<div class="table-responsive d-none d-md-block">
    <table class="table table-hover align-middle mb-0 ortho-table">
        <thead>
            <tr>
                <th>{{ $type }} No</th>
                <th>Patient</th>
                <th>Side</th>
                <th>Age / Sex</th>
                <th>Status</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
        @forelse($cases as $case)
            @php $done = $case->surgery_done; @endphp
            <tr class="case-row {{ $done ? 'row-done' : '' }}"
                data-href="{{ route('clinical.ortho.case', [$unitView->id, $case->id]) }}">
                <td class="fw-semibold font-monospace">
                    {{ $case->reg_no }}
                    @if($case->is_priority)<span class="badge bg-danger ms-1" style="font-size:.58rem;">PRIORITY</span>@endif
                </td>
                <td>
                    <div class="fw-semibold text-dark">{{ $case->patient->name }}</div>
                    <div class="text-muted small">
                        {{ $case->patient->phn ?? $case->patient->nic ?? $case->clinic_no ?? '—' }}
                    </div>
                </td>
                <td>
                    <span class="side-badge side-{{ $case->side }}">{{ strtoupper(substr($case->side, 0, 1)) }}</span>
                    <span class="small text-muted ms-1">{{ ucfirst($case->side) }}</span>
                </td>
                <td class="small">
                    {{ $case->patient->computed_age ?? '—' }} / {{ ucfirst($case->patient->gender) }}
                </td>
                <td>
                    <span class="badge rounded-pill {{ $done ? 'badge-done' : 'badge-pending' }}">
                        <i class="bi {{ $done ? 'bi-check-circle-fill' : 'bi-hourglass-split' }} me-1"></i>
                        {{ $done ? 'Surgery done' : 'Pending' }}
                    </span>
                </td>
                <td>
                    @php $remarks = $case->remarks(); @endphp
                    @if($remarks)
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($remarks as $r)
                                <span class="remark-flag"><i class="bi bi-exclamation-triangle-fill"></i>{{ $r }}</span>
                            @endforeach
                        </div>
                    @else
                        <span class="text-muted small">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center text-muted py-5">
                    <i class="bi bi-clipboard-x d-block mb-2" style="font-size:1.6rem;opacity:.4;"></i>
                    No {{ $type }} cases match this view.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

@if($cases->hasPages())
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top">
        <span class="small text-muted">
            {{ $cases->firstItem() }}–{{ $cases->lastItem() }} of {{ $cases->total() }}
        </span>
        <div class="btn-group btn-group-sm">
            <button class="btn btn-outline-secondary page-btn" data-page="{{ $cases->currentPage() - 1 }}"
                    {{ $cases->onFirstPage() ? 'disabled' : '' }}>&larr; Prev</button>
            <button class="btn btn-outline-secondary page-btn" data-page="{{ $cases->currentPage() + 1 }}"
                    {{ $cases->hasMorePages() ? '' : 'disabled' }}>Next &rarr;</button>
        </div>
    </div>
@endif

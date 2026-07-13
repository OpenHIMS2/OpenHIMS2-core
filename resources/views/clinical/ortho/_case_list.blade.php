{{-- AJAX partial: one page of the surgery register for the active type tab. --}}
<div id="case-counts" data-counts='@json($counts)' hidden></div>

<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 ortho-table">
        <thead>
            <tr>
                <th>{{ $type }} No</th>
                <th>Patient</th>
                <th>Side</th>
                <th>Age / Sex</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($cases as $case)
            @php $done = $case->surgery_done; @endphp
            <tr class="case-row {{ $done ? 'row-done' : '' }}"
                data-href="{{ route('clinical.ortho.case', [$unitView->id, $case->id]) }}">
                <td class="fw-semibold font-monospace">{{ $case->reg_no }}</td>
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
                <td class="text-end" onclick="event.stopPropagation()">
                    <a href="{{ route('clinical.ortho.case', [$unitView->id, $case->id]) }}"
                       class="btn btn-sm btn-outline-secondary">Open</a>
                    @if($canEdit)
                        <a href="{{ route('clinical.ortho.edit', [$unitView->id, $case->id]) }}"
                           class="btn btn-sm btn-outline-secondary">Edit</a>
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

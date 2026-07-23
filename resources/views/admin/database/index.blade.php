@extends('layouts.admin')
@section('title', 'Database')

@php
    $fmtBytes = function ($b) {
        $b = (int) $b;
        if ($b < 1024) return $b . ' B';
        $u = ['KB','MB','GB','TB']; $i = -1;
        do { $b /= 1024; $i++; } while ($b >= 1024 && $i < 3);
        return number_format($b, $b < 10 ? 1 : 0) . ' ' . $u[$i];
    };
@endphp

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h4 class="fw-bold mb-0"><i class="bi bi-database-fill me-2 text-primary"></i>Database</h4>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge text-bg-light border fw-normal"><i class="bi bi-hdd-fill me-1"></i>{{ $dbName }}</span>
        <span class="badge text-bg-light border fw-normal text-uppercase">{{ $driver }}</span>
        <span class="badge text-bg-light border fw-normal">{{ count($tables) }} tables</span>
        <span class="badge text-bg-light border fw-normal">{{ number_format($totalRows) }} rows</span>
        <span class="badge text-bg-light border fw-normal">{{ $fmtBytes($totalSize) }}</span>
    </div>
</div>

<div class="db-shell">
    @include('admin.database._sidebar', ['tables' => $tables, 'active' => null])

    <div class="db-main">
        {{-- ── SQL console ──────────────────────────────────────────────────── --}}
        @include('admin.database._sqlconsole', compact('sql', 'preview', 'result', 'error'))

        {{-- ── All tables ───────────────────────────────────────────────────── --}}
        <div class="db-card">
            <div class="db-side-head" style="border-radius:0;">
                <span><i class="bi bi-list-columns-reverse me-1"></i>All tables</span>
            </div>
            @if(empty($tables))
                <p class="text-muted text-center py-4 mb-0">This database has no tables.</p>
            @else
            <div class="db-grid-wrap" style="max-height:none;">
                <table class="db-grid">
                    <thead>
                        <tr>
                            <th>Table</th>
                            <th class="text-end">Rows</th>
                            <th class="text-end">Size</th>
                            <th>Engine</th>
                            <th style="width:12rem;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tables as $t)
                        <tr>
                            <td>
                                <a href="{{ route('admin.database.table', ['name' => $t['name']]) }}"
                                   class="text-decoration-none fw-semibold">
                                    <i class="bi bi-table me-1 text-primary"></i>{{ $t['name'] }}
                                </a>
                            </td>
                            <td class="text-end">{{ number_format($t['count']) }}</td>
                            <td class="text-end text-muted">{{ $fmtBytes($t['size']) }}</td>
                            <td class="text-muted">{{ $t['engine'] ?? '—' }}</td>
                            <td>
                                <a href="{{ route('admin.database.table', ['name' => $t['name'], 'tab' => 'browse']) }}"
                                   class="btn btn-sm btn-outline-primary py-0 px-2"><i class="bi bi-eye"></i> Browse</a>
                                <a href="{{ route('admin.database.table', ['name' => $t['name'], 'tab' => 'structure']) }}"
                                   class="btn btn-sm btn-outline-secondary py-0 px-2"><i class="bi bi-diagram-2"></i> Structure</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

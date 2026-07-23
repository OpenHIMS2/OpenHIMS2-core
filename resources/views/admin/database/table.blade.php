@extends('layouts.admin')
@section('title', $table . ' · Database')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h4 class="fw-bold mb-0">
        <a href="{{ route('admin.database.index') }}" class="text-decoration-none text-secondary"><i class="bi bi-database-fill"></i></a>
        <i class="bi bi-chevron-right text-black-50" style="font-size:.7rem;"></i>
        <span class="font-monospace">{{ $table }}</span>
    </h4>
    <a href="{{ route('admin.database.index', ['sql' => 'SELECT * FROM `' . $table . '` LIMIT 50;']) }}#sqlConsole"
       class="btn btn-sm btn-outline-primary"><i class="bi bi-terminal me-1"></i>Query this table</a>
</div>

<div class="db-shell">
    @include('admin.database._sidebar', ['tables' => $tables, 'active' => $table])

    <div class="db-main">
        {{-- ── Tabs ─────────────────────────────────────────────────────────── --}}
        <div class="db-tabs">
            <a class="db-tab {{ $tab === 'browse' ? 'active' : '' }}"
               href="{{ route('admin.database.table', ['name' => $table, 'tab' => 'browse']) }}">
                <i class="bi bi-eye"></i>Browse
            </a>
            <a class="db-tab {{ $tab === 'structure' ? 'active' : '' }}"
               href="{{ route('admin.database.table', ['name' => $table, 'tab' => 'structure']) }}">
                <i class="bi bi-diagram-2"></i>Structure
            </a>
        </div>

        @if($tab === 'browse')
        {{-- ── Browse rows ──────────────────────────────────────────────────── --}}
        <div class="db-card">
            <div class="db-side-head" style="border-radius:0;">
                <span>
                    @if($total > 0)
                        Rows {{ number_format($offset + 1) }}–{{ number_format(min($offset + $perPage, $total)) }} of {{ number_format($total) }}
                    @else
                        0 rows
                    @endif
                </span>
                @if($pages > 1)
                <span class="d-flex align-items-center gap-2" style="text-transform:none;letter-spacing:0;">
                    <a class="btn btn-sm btn-outline-secondary py-0 px-2 {{ $page <= 1 ? 'disabled' : '' }}"
                       href="{{ route('admin.database.table', ['name' => $table, 'tab' => 'browse', 'page' => $page - 1]) }}"><i class="bi bi-chevron-left"></i></a>
                    <span class="text-muted fw-normal">Page {{ $page }} / {{ $pages }}</span>
                    <a class="btn btn-sm btn-outline-secondary py-0 px-2 {{ $page >= $pages ? 'disabled' : '' }}"
                       href="{{ route('admin.database.table', ['name' => $table, 'tab' => 'browse', 'page' => $page + 1]) }}"><i class="bi bi-chevron-right"></i></a>
                </span>
                @endif
            </div>

            @if(empty($rows))
                <p class="text-muted text-center py-4 mb-0">This table is empty.</p>
            @else
            <div class="db-grid-wrap">
                <table class="db-grid">
                    <thead>
                        <tr>
                            <th class="rownum">#</th>
                            @foreach($columns as $c)
                            <th class="{{ in_array($c['Field'], $primaryKeys, true) ? 'pk' : '' }}">
                                {{ $c['Field'] }}@if(in_array($c['Field'], $primaryKeys, true))<span class="db-badge-pk">PK</span>@endif
                                <span class="ty">{{ \Illuminate\Support\Str::before($c['Type'], '(') ?: $c['Type'] }}</span>
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $i => $row)
                        <tr>
                            <td class="rownum">{{ $offset + $i + 1 }}</td>
                            @foreach($columnNames as $col)
                            <td title="{{ is_null($row[$col] ?? null) ? 'NULL' : ($row[$col] ?? '') }}">
                                @if(is_null($row[$col] ?? null))<span class="db-null">NULL</span>
                                @else{{ \Illuminate\Support\Str::limit((string) $row[$col], 200) }}@endif
                            </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        @else
        {{-- ── Structure ────────────────────────────────────────────────────── --}}
        <div class="db-card mb-3">
            <div class="db-side-head" style="border-radius:0;">
                <span><i class="bi bi-diagram-2 me-1"></i>Columns ({{ count($columns) }})</span>
            </div>
            <div class="db-grid-wrap" style="max-height:none;">
                <table class="db-grid">
                    <thead>
                        <tr>
                            <th class="rownum">#</th>
                            <th>Field</th><th>Type</th><th>Null</th><th>Key</th>
                            <th>Default</th><th>Extra</th><th>Collation</th><th>Comment</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($columns as $i => $c)
                        <tr>
                            <td class="rownum">{{ $i + 1 }}</td>
                            <td class="fw-semibold">
                                {{ $c['Field'] }}
                                @if($c['Key'] === 'PRI')<span class="db-badge-pk">PK</span>@endif
                            </td>
                            <td class="text-primary">{{ $c['Type'] }}</td>
                            <td>{{ $c['Null'] === 'YES' ? 'YES' : 'NO' }}</td>
                            <td>{{ $c['Key'] ?: '—' }}</td>
                            <td>@if(is_null($c['Default']))<span class="db-null">NULL</span>@else{{ $c['Default'] }}@endif</td>
                            <td class="text-muted">{{ $c['Extra'] ?: '—' }}</td>
                            <td class="text-muted">{{ $c['Collation'] ?? '—' ?: '—' }}</td>
                            <td class="text-muted">{{ $c['Comment'] ?: '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="db-card">
            <div class="db-side-head" style="border-radius:0;">
                <span><i class="bi bi-key me-1"></i>Indexes ({{ count(collect($indexes)->pluck('Key_name')->unique()) }})</span>
            </div>
            @if(empty($indexes))
                <p class="text-muted text-center py-4 mb-0">No indexes.</p>
            @else
            <div class="db-grid-wrap" style="max-height:none;">
                <table class="db-grid">
                    <thead>
                        <tr><th>Key name</th><th>Column</th><th>Unique</th><th>Seq</th><th>Type</th></tr>
                    </thead>
                    <tbody>
                        @foreach($indexes as $ix)
                        <tr>
                            <td class="fw-semibold">
                                {{ $ix['Key_name'] }}
                                @if($ix['Key_name'] === 'PRIMARY')<span class="db-badge-pk">PK</span>@endif
                            </td>
                            <td class="text-primary">{{ $ix['Column_name'] }}</td>
                            <td>{{ $ix['Non_unique'] ? 'No' : 'Yes' }}</td>
                            <td class="text-muted">{{ $ix['Seq_in_index'] }}</td>
                            <td class="text-muted">{{ $ix['Index_type'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
        @endif
    </div>
</div>
@endsection

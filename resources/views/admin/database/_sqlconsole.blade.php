@php
    /** @var string $sql  @var bool $preview  @var array|null $result  @var string|null $error */
@endphp

<div class="db-card mb-3" id="sqlConsole">
    <div class="db-side-head" style="border-radius:0;">
        <span><i class="bi bi-terminal me-1"></i>SQL console</span>
        <span class="text-danger" style="font-size:.68rem;text-transform:none;letter-spacing:0;font-weight:600;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>runs against the live database
        </span>
    </div>
    <div class="p-3">
        <form method="POST" action="{{ route('admin.database.sql') }}">
            @csrf
            <textarea name="sql" id="sqlBox" spellcheck="false" required
                class="form-control font-monospace"
                style="min-height:9rem; font-size:.85rem; line-height:1.55; tab-size:4; white-space:pre; overflow-wrap:normal; overflow-x:auto; background:#0f172a; color:#e2e8f0; border-color:#1e293b;"
                placeholder="SELECT * FROM users LIMIT 10;">{{ old('sql', $sql) }}</textarea>

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="preview" value="1"
                        id="previewChk" {{ old('preview', $preview) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="previewChk">
                        <strong>Preview (roll back)</strong> — run a write inside a transaction and
                        undo it, reporting rows affected without saving. Ignored for reads.
                    </label>
                </div>
                <div class="d-flex gap-2">
                    <button type="reset" class="btn btn-outline-secondary btn-sm">Clear</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-play-fill me-1"></i>Run SQL <span class="opacity-50 ms-1 d-none d-md-inline">⌘/Ctrl+↵</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@if($error)
<div class="db-card mb-3">
    <div class="db-side-head" style="border-radius:0;background:#fef2f2;color:#b91c1c;">
        <span><i class="bi bi-x-octagon me-1"></i>Query failed</span>
    </div>
    <div class="p-3"><pre class="mb-0 small text-danger" style="white-space:pre-wrap;">{{ $error }}</pre></div>
</div>
@endif

@if($result && $result['type'] === 'affected')
<div class="db-card mb-3">
    <div class="p-3 d-flex align-items-center gap-3">
        <i class="bi {{ $result['previewed'] ? 'bi-arrow-counterclockwise text-warning' : 'bi-check-circle-fill text-success' }}" style="font-size:1.75rem;"></i>
        <div>
            <div class="fw-bold">{{ $result['verb'] }} — {{ $result['affected'] }} {{ \Illuminate\Support\Str::plural('row', $result['affected']) }} affected</div>
            <div class="small text-muted">
                @if($result['previewed'])
                    Previewed only — the transaction was rolled back, nothing was saved.
                @else
                    Committed to the database.
                @endif
            </div>
        </div>
    </div>
</div>
@endif

@if($result && $result['type'] === 'rows')
<div class="db-card mb-3">
    <div class="db-side-head" style="border-radius:0;">
        <span><i class="bi bi-table me-1"></i>{{ number_format($result['total']) }} {{ \Illuminate\Support\Str::plural('row', $result['total']) }} returned</span>
        @if($result['truncated'])
            <span class="badge text-bg-warning">Showing first {{ count($result['rows']) }}</span>
        @endif
    </div>
    @if(empty($result['columns']))
        <p class="text-muted text-center py-4 mb-0">Query ran successfully but returned no rows.</p>
    @else
    <div class="db-grid-wrap">
        <table class="db-grid">
            <thead>
                <tr>
                    <th class="rownum">#</th>
                    @foreach($result['columns'] as $col)<th>{{ $col }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($result['rows'] as $i => $row)
                <tr>
                    <td class="rownum">{{ $i + 1 }}</td>
                    @foreach($result['columns'] as $col)
                    <td title="{{ is_null($row[$col]) ? 'NULL' : $row[$col] }}">
                        @if(is_null($row[$col]))<span class="db-null">NULL</span>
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
@endif

@push('scripts')
<script>
    (function () {
        var box = document.getElementById('sqlBox');
        if (!box) return;
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Tab') {
                e.preventDefault();
                var s = this.selectionStart, t = this.selectionEnd;
                this.value = this.value.slice(0, s) + '\t' + this.value.slice(t);
                this.selectionStart = this.selectionEnd = s + 1;
            }
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') this.form.submit();
        });
        // Jump to results when the page loads with output.
        if (window.location.hash === '' && document.querySelector('#sqlConsole ~ .db-card')) {
            // no-op: keep scroll natural
        }
    })();
</script>
@endpush

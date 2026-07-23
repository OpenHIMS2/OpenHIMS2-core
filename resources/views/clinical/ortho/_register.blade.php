{{--
    Shared surgery register — the body of both the Ortho doctor and nurse views.
    Expects: $unitView, $unit, $viewTemplate, and $canEdit (doctor = true).
--}}

{{-- ── Role Banner ─────────────────────────────────────────────────────────── --}}
<div class="role-banner">
    <div class="d-flex align-items-center justify-content-between position-relative" style="z-index:1;">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width:3rem;height:3rem;background:rgba(255,255,255,.18);backdrop-filter:blur(4px);">
                <i class="bi {{ $canEdit ? 'bi-person-badge-fill' : 'bi-heart-pulse-fill' }}"
                   style="font-size:1.45rem;color:white;"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-0 text-white">{{ $viewTemplate->name }}</h5>
                <p class="mb-0 small text-white" style="opacity:.82;">
                    <i class="bi bi-building me-1"></i>{{ $unit->name }}
                    <span class="banner-inst">
                        <span class="mx-2" style="opacity:.5;">·</span>
                        <i class="bi bi-geo-alt me-1"></i>{{ $unit->institution->name }}
                    </span>
                </p>
            </div>
        </div>
        <div class="text-end flex-shrink-0">
            <div class="fw-bold text-white" style="font-size:1.05rem;">
                {{ $canEdit ? 'Surgery Register' : 'Surgery Register (read-only)' }}
            </div>
            <div class="small text-white" style="opacity:.75;">{{ now()->format('l, d F Y') }}</div>
        </div>
    </div>
</div>

{{-- ── Register ────────────────────────────────────────────────────────────── --}}
<div class="card ortho-card">
    <div class="card-header ortho-card-header px-4 py-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-clipboard2-pulse-fill" style="color:var(--c);"></i>
                <span class="fw-semibold text-dark">Arthroplasty Cases</span>
            </div>
            @if($canEdit)
                <button type="button" class="btn btn-sm fw-semibold" id="new-case-btn"
                        style="background:var(--c);color:white;border-radius:.5rem;">
                    <i class="bi bi-plus-circle-fill me-1"></i>New case
                </button>
            @endif
        </div>

        <div class="input-group search-wrap mb-2">
            <span class="input-group-text border-end-0">
                <i class="bi bi-search text-muted" style="font-size:.82rem;"></i>
            </span>
            <input type="text" id="search-input" class="form-control border-start-0 ps-1"
                   placeholder="Search by reg no, patient name, NIC, PHN, mobile or clinic no…" autocomplete="off">
            {{-- Phone-only: reveal the filter row --}}
            <button type="button" class="btn filter-toggle-btn" id="filter-toggle-btn"
                    aria-label="Filters" aria-expanded="false">
                <i class="bi bi-sliders"></i>
            </button>
        </div>

        <div id="filters-wrap" class="filters-wrap">
            <div class="row g-2 filter-row">
                <div class="col-6 col-sm-3">
                    <select id="filter-status" class="form-select form-select-sm">
                        <option value="pending" selected>Pending</option>
                        <option value="">All statuses</option>
                        <option value="done">Surgery done</option>
                    </select>
                </div>
                <div class="col-6 col-sm-3">
                    <select id="filter-cat" class="form-select form-select-sm">
                        <option value="">All categories</option>
                        @foreach(\App\Models\SurgeryCase::CATEGORIES as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-sm-3">
                    <select id="filter-side" class="form-select form-select-sm">
                        <option value="">Any side</option>
                        <option value="left">Left</option>
                        <option value="right">Right</option>
                    </select>
                </div>
                <div class="col-6 col-sm-3">
                    <select id="filter-year" class="form-select form-select-sm">
                        <option value="">All years</option>
                        @foreach(range(date('Y'), date('Y') - 4) as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Type tabs --}}
    <div class="px-4 pt-3">
        <ul class="nav nav-pills ortho-tabs gap-2">
            @foreach(\App\Models\SurgeryCase::TYPES as $t)
                <li class="nav-item">
                    <button class="nav-link type-tab {{ $loop->first ? 'active' : '' }}" data-type="{{ $t }}">
                        {{ $t }}
                        <span class="badge tab-count" data-count-for="{{ $t }}">0</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="card-body p-0 pt-3">
        <div id="case-list-container">
            <div class="text-center py-5 text-muted">
                <div class="spinner-border spinner-border-sm" role="status"></div>
                <p class="mt-2 mb-0 small">Loading…</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const casesUrl = "{{ route('clinical.ortho.cases', $unitView->id) }}";
    const state = { type: 'THR', page: 1 };

    const container = document.getElementById('case-list-container');

    function params() {
        return new URLSearchParams({
            type:   state.type,
            page:   state.page,
            search: document.getElementById('search-input').value,
            status: document.getElementById('filter-status').value,
            cat:    document.getElementById('filter-cat').value,
            side:   document.getElementById('filter-side').value,
            year:   document.getElementById('filter-year').value,
        });
    }

    function fetchCases() {
        container.innerHTML =
            '<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm" role="status"></div></div>';

        fetch(casesUrl + '?' + params(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.text())
            .then(html => {
                container.innerHTML = html;
                syncCounts();
                bindRows();
                bindPager();
            });
    }

    // Tab badges come back with every list response, so they always match the filters.
    function syncCounts() {
        const el = document.getElementById('case-counts');
        if (!el) return;
        const counts = JSON.parse(el.dataset.counts);
        document.querySelectorAll('.tab-count').forEach(b => {
            b.textContent = counts[b.dataset.countFor] ?? 0;
        });
    }

    function bindRows() {
        container.querySelectorAll('.case-row[data-href]').forEach(row => {
            row.addEventListener('click', function () { location.href = this.dataset.href; });
        });
    }

    function bindPager() {
        container.querySelectorAll('.page-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                state.page = parseInt(this.dataset.page, 10);
                fetchCases();
            });
        });
    }

    // Tabs
    document.querySelectorAll('.type-tab').forEach(tab => {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.type-tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            state.type = this.dataset.type;
            state.page = 1;
            fetchCases();
        });
    });

    // Phone-only: slide the filter row down / up under the search bar.
    const filterToggle = document.getElementById('filter-toggle-btn');
    const filtersWrap  = document.getElementById('filters-wrap');
    filterToggle.addEventListener('click', function () {
        const open = filtersWrap.classList.toggle('open');
        filterToggle.classList.toggle('active', open);
        filterToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    // Filters — any change resets to page 1
    function onFilterChange() { state.page = 1; fetchCases(); }

    let debounceTimer;
    document.getElementById('search-input').addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(onFilterChange, 400);
    });
    ['filter-status', 'filter-cat', 'filter-side', 'filter-year'].forEach(id => {
        document.getElementById(id).addEventListener('change', onFilterChange);
    });

    fetchCases();
})();
</script>
@endpush

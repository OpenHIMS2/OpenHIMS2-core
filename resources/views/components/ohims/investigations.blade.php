{{--
  INV-LAB — Investigations
  ────────────────────────────────────────────────────────────────────────────
  Results grouped by test name, each group carrying its own Chart/Table toggle
  so a trend across visits is one click from the entry form. A group whose
  values are all numeric is charted; anything else falls back to a value/date
  list rather than pretending text can be plotted.

  Add and delete are AJAX so a result lands without discarding the rest of the
  visit form. Test names default to the Investigations terminology box, which
  is bound to LOINC — an investigation is a question, not a diagnosis.
--}}
@props([
    'visit',
    'unitView',
    'data'     => [],
    'options'  => null,
    'readonly' => null,
    'title'    => 'Investigations',
])

@php
    $componentEnabled = app(\App\Services\Components\ComponentRegistry::class)->enabled('INV-LAB');

    $invReadonly = $readonly ?? ($visit->status === 'visited');
    $invData     = $data ?: [];

    // The selectable list comes from the LOINC-bound terminology box; the
    // hard-coded fallback keeps the form usable on a install with no seed.
    $invOptions = $options ?? \App\Models\TerminologyTerm::where('category', 'investigations')
        ->orderBy('term')
        ->pluck('term')
        ->all();

    if (empty($invOptions)) {
        $invOptions = ['FBS', 'HbA1c', 'Serum creatinine', 'Total cholesterol', 'TSH'];
    }

    $hasAnyInv = ! empty($invData);
@endphp

@if($componentEnabled)
<div class="card border-0 shadow-sm mb-4 ohims-investigations"
     data-component="INV-LAB" data-short-code="INV-LAB">
    <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
        <span class="fw-semibold">
            <i class="bi bi-flask me-2 text-success"></i>{{ $title }}
        </span>
    </div>
    <div class="card-body p-4">

        @unless($invReadonly)
        <form id="inv-form" class="row g-2 align-items-end mb-3">
            @csrf
            <div class="col-sm-3">
                <label class="form-label form-label-sm mb-1">Investigation</label>
                <select name="name" id="inv_name" class="form-select form-select-sm" required>
                    <option value="" disabled selected>Select…</option>
                    @foreach($invOptions as $invOpt)
                        <option value="{{ $invOpt }}">{{ $invOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-2">
                <label class="form-label form-label-sm mb-1">Value</label>
                <input type="text" name="value" id="inv_value" class="form-control form-control-sm"
                       placeholder="e.g. 5.6 mmol/L" required maxlength="100">
            </div>
            <div class="col-sm-2">
                <label class="form-label form-label-sm mb-1">Date</label>
                <input type="date" name="inv_date" id="inv_date" class="form-control form-control-sm" required>
            </div>
            <div class="col-sm-2">
                <label class="form-label form-label-sm mb-1">Time</label>
                <input type="time" name="inv_time" id="inv_time" class="form-control form-control-sm" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Add
                </button>
            </div>
        </form>
        <script>
        (function () {
            var n = new Date(), p = function (x) { return String(x).padStart(2, '0'); };
            var d = document.getElementById('inv_date'), t = document.getElementById('inv_time');
            if (d) d.value = n.getFullYear() + '-' + p(n.getMonth() + 1) + '-' + p(n.getDate());
            if (t) t.value = p(n.getHours()) + ':' + p(n.getMinutes());
        })();
        </script>
        @endunless

        <div id="inv-empty" class="text-center py-4 text-muted border rounded {{ $hasAnyInv ? 'd-none' : '' }}">
            <i class="bi bi-flask" style="font-size:2rem;opacity:.15;"></i>
            <p class="mt-2 small mb-0">No investigations recorded yet</p>
        </div>

        <div id="inv-container" class="{{ $hasAnyInv ? '' : 'd-none' }}">
            @foreach($invData as $invName => $readings)
            @php $sk = \Illuminate\Support\Str::slug($invName, '-'); @endphp
            <div class="inv-group mb-4 {{ ! $loop->first ? 'border-top pt-3' : '' }}"
                 id="inv-group-{{ $sk }}" data-inv-name="{{ $invName }}" data-safe-key="{{ $sk }}">

                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-semibold small">{{ $invName }}</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary active inv-view-btn"
                                data-group="{{ $sk }}" data-view="chart">
                            <i class="bi bi-graph-up"></i> Chart
                        </button>
                        <button type="button" class="btn btn-outline-secondary inv-view-btn"
                                data-group="{{ $sk }}" data-view="table">
                            <i class="bi bi-table"></i> Table
                        </button>
                    </div>
                </div>

                <div id="inv-chart-view-{{ $sk }}">
                    <canvas id="inv-chart-{{ $sk }}" height="120"></canvas>
                </div>

                <div id="inv-table-view-{{ $sk }}" style="display:none;">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Value</th>
                                <th>Date &amp; Time</th>
                                <th>Visit</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="inv-tbody-{{ $sk }}">
                            @foreach($readings as $r)
                            <tr id="{{ $r['id'] ? 'inv-row-'.$r['id'] : '' }}"
                                class="{{ $r['current'] ? 'table-primary bg-opacity-10' : '' }}"
                                data-inv-id="{{ $r['id'] }}"
                                data-value="{{ $r['value'] }}"
                                data-recorded-at="{{ $r['recorded_at'] }}">
                                <td class="fw-semibold">{{ $r['value'] }}</td>
                                <td class="small">{{ $r['recorded_at'] }}</td>
                                <td class="small text-muted">{{ $r['visit_label'] }}</td>
                                <td class="text-end">
                                    @if(! $invReadonly && $r['deletable'] && $r['id'])
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger py-0 px-1 inv-delete-btn"
                                            data-id="{{ $r['id'] }}"
                                            data-url="{{ route('clinical.doctor.investigation.delete', [$unitView->id, $r['id']]) }}"
                                            data-group="{{ $sk }}">
                                        <i class="bi bi-trash3" style="font-size:.7rem;"></i>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        </div>

    </div>
</div>

@push('scripts')
<script>
(function () {
    'use strict';

    // ── Helpers ──────────────────────────────────────────────────────────────
    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function invSlug(name) {
        return name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    }
    function hexToRgba(hex, a) {
        const r = parseInt(hex.slice(1,3),16), g = parseInt(hex.slice(3,5),16), b = parseInt(hex.slice(5,7),16);
        return `rgba(${r},${g},${b},${a})`;
    }

    // ── Per-type color palette ────────────────────────────────────────────────
    const INV_COLORS = {
        'fbs':               '#3b82f6',
        'hba1c':             '#ef4444',
        'serum-creatinine':  '#8b5cf6',
        'total-cholesterol': '#f59e0b',
        'tsh':               '#10b981',
    };
    function colorFor(sk) { return INV_COLORS[sk] || '#6b7280'; }

    // ── In-memory data store (initialized from server) ────────────────────────
    const INV_HISTORY = @json($invData);   // { "FBS": [{id,value,recorded_at,visit_label,current,deletable},...] }
    const invCharts   = {};                    // sk → { chart, readings }

    // ── Initialize charts for all groups rendered by PHP ─────────────────────
    Object.entries(INV_HISTORY).forEach(([name, readings]) => {
        const sk = invSlug(name);
        initInvChart(sk, name, readings);
    });

    // ── Bind toggle buttons for PHP-rendered groups ───────────────────────────
    document.querySelectorAll('.inv-view-btn').forEach(bindToggle);

    // ── Chart factory ─────────────────────────────────────────────────────────
    function initInvChart(sk, name, readings) {
        const canvas = document.getElementById('inv-chart-' + sk);
        if (!canvas) return;
        const color = colorFor(sk);

        const labels   = readings.map(r => r.recorded_at);
        const values   = readings.map(r => parseFloat(r.value));
        const ptColors = readings.map(r => r.current ? '#ef4444' : color);
        const ptSizes  = readings.map(r => r.current ? 7 : 5);

        const chart = new Chart(canvas, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: name,
                    data: values,
                    borderColor: color,
                    backgroundColor: hexToRgba(color, 0.08),
                    pointBackgroundColor: ptColors,
                    pointRadius: ptSizes,
                    pointHoverRadius: 7,
                    tension: 0.35,
                    fill: true,
                }],
            },
            options: {
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => {
                                const r = readings[ctx.dataIndex];
                                return r ? `${r.value}  •  ${r.visit_label}` : ctx.formattedValue;
                            },
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        title: { display: true, text: name, font: { size: 10 } },
                    },
                    x: { ticks: { maxRotation: 45, font: { size: 10 } } },
                },
            },
        });

        invCharts[sk] = { chart, readings };
    }

    // ── Chart/table toggle binding ─────────────────────────────────────────────
    function bindToggle(btn) {
        btn.addEventListener('click', function () {
            const sk   = this.dataset.group;
            const view = this.dataset.view;
            document.getElementById('inv-chart-view-' + sk).style.display = view === 'chart' ? '' : 'none';
            document.getElementById('inv-table-view-' + sk).style.display = view === 'table' ? '' : 'none';
            document.querySelectorAll(`.inv-view-btn[data-group="${sk}"]`)
                .forEach(b => b.classList.toggle('active', b === this));
        });
    }

    // ── Create a new group (when a new inv type is added via AJAX) ─────────────
    function createInvGroup(name, firstReading) {
        const sk = invSlug(name);
        const container = document.getElementById('inv-container');
        const hasBorder = container.querySelector('.inv-group') ? 'border-top pt-3' : '';

        const group = document.createElement('div');
        group.className = `inv-group mb-4 ${hasBorder}`;
        group.id        = 'inv-group-' + sk;
        group.dataset.invName  = name;
        group.dataset.safeKey  = sk;
        group.innerHTML = `
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fw-semibold small">${escHtml(name)}</span>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary active inv-view-btn"
                            data-group="${sk}" data-view="chart">
                        <i class="bi bi-graph-up"></i> Chart
                    </button>
                    <button type="button" class="btn btn-outline-secondary inv-view-btn"
                            data-group="${sk}" data-view="table">
                        <i class="bi bi-table"></i> Table
                    </button>
                </div>
            </div>
            <div id="inv-chart-view-${sk}">
                <canvas id="inv-chart-${sk}" height="120"></canvas>
            </div>
            <div id="inv-table-view-${sk}" style="display:none;">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th>Value</th><th>Date &amp; Time</th><th>Visit</th><th></th></tr>
                    </thead>
                    <tbody id="inv-tbody-${sk}"></tbody>
                </table>
            </div>`;
        container.appendChild(group);
        group.querySelectorAll('.inv-view-btn').forEach(bindToggle);
        initInvChart(sk, name, [firstReading]);
    }

    // ── Append a row to a group's table ──────────────────────────────────────
    function appendInvRow(sk, reading, deleteUrl) {
        const tbody = document.getElementById('inv-tbody-' + sk);
        if (!tbody) return;
        const tr = document.createElement('tr');
        tr.id = 'inv-row-' + reading.id;
        tr.className = 'table-primary bg-opacity-10';
        tr.dataset.invId     = reading.id;
        tr.dataset.value     = reading.value;
        tr.dataset.recordedAt = reading.recorded_at;
        tr.innerHTML = `
            <td class="fw-semibold">${escHtml(reading.value)}</td>
            <td class="small">${escHtml(reading.recorded_at)}</td>
            <td class="small text-muted">This Visit</td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 inv-delete-btn"
                        data-id="${reading.id}" data-url="${deleteUrl}" data-group="${sk}">
                    <i class="bi bi-trash3" style="font-size:.7rem;"></i>
                </button>
            </td>`;
        tbody.appendChild(tr);
    }

    @unless($invReadonly)
    // ── Add investigation ─────────────────────────────────────────────────────
    const CSRF      = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const STORE_URL = "{{ route('clinical.doctor.investigation.store', [$unitView->id, $visit->id]) }}";
    const DEL_BASE  = "{{ url('clinical/' . $unitView->id . '/investigation') }}";
    const form      = document.getElementById('inv-form');
    const emptyEl   = document.getElementById('inv-empty');
    const container = document.getElementById('inv-container');

    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const fd   = new FormData(form);
            const body = Object.fromEntries(fd.entries());
            try {
                const r    = await fetch(STORE_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify(body),
                });
                const data = await r.json();
                if (!data.ok) return;

                const inv = data.investigation;
                const sk  = invSlug(inv.name);
                const reading = { id: inv.id, value: inv.value, recorded_at: inv.recorded_at,
                                  visit_label: 'This Visit', current: true, deletable: true };
                const deleteUrl = DEL_BASE + '/' + inv.id;

                // Hide empty state
                if (emptyEl) emptyEl.classList.add('d-none');
                container.classList.remove('d-none');

                if (!invCharts[sk]) {
                    // New investigation type — create the whole group
                    createInvGroup(inv.name, reading);
                } else {
                    // Existing group — push to chart
                    const ci = invCharts[sk];
                    ci.readings.push(reading);
                    ci.chart.data.labels.push(reading.recorded_at);
                    ci.chart.data.datasets[0].data.push(parseFloat(reading.value));
                    ci.chart.data.datasets[0].pointBackgroundColor.push('#ef4444');
                    ci.chart.data.datasets[0].pointRadius.push(7);
                    ci.chart.update();
                    appendInvRow(sk, reading, deleteUrl);
                }

                form.reset();
                const n = new Date(), p = x => String(x).padStart(2,'0');
                document.getElementById('inv_date').value = `${n.getFullYear()}-${p(n.getMonth()+1)}-${p(n.getDate())}`;
                document.getElementById('inv_time').value = `${p(n.getHours())}:${p(n.getMinutes())}`;
            } catch (err) { console.error(err); }
        });
    }

    // ── Delete investigation (event delegation on whole page) ─────────────────
    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('.inv-delete-btn');
        if (!btn) return;
        if (!confirm('Delete this investigation result?')) return;

        const id  = parseInt(btn.dataset.id);
        const sk  = btn.dataset.group;
        const url = btn.dataset.url;
        try {
            const r    = await fetch(url, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ _method: 'DELETE' }),
            });
            const data = await r.json();
            if (!data.ok) return;

            // Remove DOM row
            const row = document.getElementById('inv-row-' + id);
            if (row) row.remove();

            // Rebuild chart from remaining readings in memory
            const ci = invCharts[sk];
            if (ci) {
                ci.readings = ci.readings.filter(r => r.id !== id);
                ci.chart.data.labels                            = ci.readings.map(r => r.recorded_at);
                ci.chart.data.datasets[0].data                  = ci.readings.map(r => parseFloat(r.value));
                ci.chart.data.datasets[0].pointBackgroundColor  = ci.readings.map(r => r.current ? '#ef4444' : colorFor(sk));
                ci.chart.data.datasets[0].pointRadius           = ci.readings.map(r => r.current ? 7 : 5);
                ci.chart.update();

                // If no readings remain, remove the entire group
                if (ci.readings.length === 0) {
                    const group = document.getElementById('inv-group-' + sk);
                    if (group) group.remove();
                    delete invCharts[sk];
                }
            }

            // Show empty state if no groups remain
            if (!document.querySelector('#inv-container .inv-group')) {
                container.classList.add('d-none');
                if (emptyEl) emptyEl.classList.remove('d-none');
            }
        } catch (err) { console.error(err); }
    });
    @endunless

})();
</script>

@endpush
@endif

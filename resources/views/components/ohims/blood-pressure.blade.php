{{--
  BP-VITAL — Blood Pressure
  ────────────────────────────────────────────────────────────────────────────
  Add form + Chart/Table toggle over one merged reading series: this visit's
  doctor readings, this visit's admission reading, and every reading from the
  visits passed in `prevVisits`. Readings from earlier visits are drawn muted
  so the current visit stays legible against its own history.

  Only doctor-entered readings of the current visit are deletable — an
  admission reading belongs to the registration record, and a previous visit's
  readings belong to a visit that is already closed.
--}}
@props([
    'visit',
    'unitView',
    'prevVisits' => null,
    'readonly'   => null,
    'mode'       => 'full',
    'title'      => 'Blood Pressure',
])

@php
    $componentEnabled = app(\App\Services\Components\ComponentRegistry::class)->enabled('BP-VITAL');

    $bpPrevVisits = $prevVisits ?? collect();
    $bpReadonly   = $readonly ?? ($visit->status === 'visited');
    $showChart    = in_array($mode, ['full', 'chart'], true);
    $showTable    = in_array($mode, ['full', 'table'], true);

    /* Merge every reading into one series, oldest first. */
    $bpAll = collect();

    foreach ($bpPrevVisits as $pv) {
        $pvLabel = 'Visit #' . $pv->visit_number . ' '
            . ($pv->visit_date instanceof \Carbon\Carbon
                ? $pv->visit_date->format('d M')
                : \Carbon\Carbon::parse($pv->visit_date)->format('d M'));

        if ($pv->bp_systolic && $pv->bp_diastolic) {
            $bpAll->push((object) [
                'id' => null, 'systolic' => (int) $pv->bp_systolic, 'diastolic' => (int) $pv->bp_diastolic,
                'recorded_at' => $pv->created_at, 'source' => 'prev_admission', 'visit_label' => $pvLabel,
            ]);
        }

        foreach ($pv->bpReadings as $r) {
            $bpAll->push((object) [
                'id' => $r->id, 'systolic' => (int) $r->systolic, 'diastolic' => (int) $r->diastolic,
                'recorded_at' => $r->recorded_at, 'source' => 'prev_doctor', 'visit_label' => $pvLabel,
            ]);
        }
    }

    if ($visit->bp_systolic && $visit->bp_diastolic) {
        $bpAll->push((object) [
            'id' => null, 'systolic' => (int) $visit->bp_systolic, 'diastolic' => (int) $visit->bp_diastolic,
            'recorded_at' => $visit->created_at, 'source' => 'admission', 'visit_label' => 'This Visit',
        ]);
    }

    foreach ($visit->bpReadings as $r) {
        $bpAll->push((object) [
            'id' => $r->id, 'systolic' => (int) $r->systolic, 'diastolic' => (int) $r->diastolic,
            'recorded_at' => $r->recorded_at, 'source' => 'doctor', 'visit_label' => 'This Visit',
        ]);
    }

    $bpAll = $bpAll->sortBy('recorded_at')->values();

    $bpChartData = $bpAll->map(fn ($r) => [
        'label'     => \Carbon\Carbon::parse($r->recorded_at)->format('d M Y'),
        'sublabel'  => $r->visit_label ?? '',
        'systolic'  => $r->systolic,
        'diastolic' => $r->diastolic,
        'source'    => $r->source,
    ])->values()->toArray();
@endphp

@if($componentEnabled)
@once
@push('styles')
<style>
    .ohims-bp .bp-table td { vertical-align:middle; font-size:.875rem; }
    .ohims-bp .section-label { font-size:.75rem; font-weight:600; text-transform:uppercase;
                               letter-spacing:.05em; color:#64748b; margin-bottom:.5rem; }
</style>
@endpush
@endonce

<div class="ohims-bp" data-component="BP-VITAL" data-short-code="BP-VITAL">

    @if($title)
        <div class="section-label mb-3">{{ $title }}</div>
    @endif

    @unless($bpReadonly)
    <form method="POST"
          action="{{ route('clinical.doctor.bp.store', [$unitView->id, $visit->id]) }}"
          class="row g-2 align-items-end mb-3">
        @csrf
        <div class="col-auto">
            <label class="form-label small fw-semibold mb-1">Systolic</label>
            <div class="input-group input-group-sm">
                <input type="number" name="systolic" class="form-control" min="40" max="300" style="width:75px;" required>
                <span class="input-group-text text-muted" style="font-size:.75rem;">mmHg</span>
            </div>
        </div>
        <div class="col-auto">
            <label class="form-label small fw-semibold mb-1">Diastolic</label>
            <div class="input-group input-group-sm">
                <input type="number" name="diastolic" class="form-control" min="20" max="200" style="width:75px;" required>
                <span class="input-group-text text-muted" style="font-size:.75rem;">mmHg</span>
            </div>
        </div>
        <div class="col-auto">
            <label class="form-label small fw-semibold mb-1">Date</label>
            <input type="date" name="bp_date" id="bp_date" class="form-control form-control-sm" required>
        </div>
        <div class="col-auto">
            <label class="form-label small fw-semibold mb-1">Time</label>
            <input type="time" name="bp_time" id="bp_time" class="form-control form-control-sm" required>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Add
            </button>
        </div>
        @error('systolic') <div class="col-12"><span class="text-danger small">{{ $message }}</span></div> @enderror
        @error('diastolic') <div class="col-12"><span class="text-danger small">{{ $message }}</span></div> @enderror
    </form>
    <script>
    (function () {
        var n = new Date(), p = function (x) { return String(x).padStart(2, '0'); };
        var d = document.getElementById('bp_date'), t = document.getElementById('bp_time');
        if (d) d.value = n.getFullYear() + '-' + p(n.getMonth() + 1) + '-' + p(n.getDate());
        if (t) t.value = p(n.getHours()) + ':' + p(n.getMinutes());
    })();
    </script>
    @endunless

    @if($showChart && $showTable)
    <div class="d-flex justify-content-end mb-2">
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-outline-secondary active" id="bp-chart-btn">
                <i class="bi bi-graph-up"></i> Chart
            </button>
            <button type="button" class="btn btn-outline-secondary" id="bp-table-btn">
                <i class="bi bi-table"></i> Table
            </button>
        </div>
    </div>
    @endif

    @if($showChart)
    <div id="bp-chart-view">
        @if($bpAll->isEmpty())
            <div class="text-center py-4 text-muted border rounded">
                <i class="bi bi-heart-pulse" style="font-size:2rem;opacity:.15;"></i>
                <p class="mt-2 small mb-0">No readings recorded yet</p>
            </div>
        @else
            <canvas id="bp-chart" height="160"></canvas>
        @endif
    </div>
    @endif

    @if($showTable)
    <div id="bp-table-view" @if($showChart) style="display:none;" @endif>
        <table class="table table-sm table-bordered bp-table mb-0">
            <thead class="table-light">
                <tr>
                    <th>Systolic</th>
                    <th>Diastolic</th>
                    <th>Status</th>
                    <th>Date &amp; Time</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($bpAll as $r)
                    @php
                        $sys = $r->systolic; $dia = $r->diastolic;
                        if ($sys >= 180 || $dia >= 120)    { $stText = 'Crisis';   $stCls = 'danger'; }
                        elseif ($sys >= 140 || $dia >= 90) { $stText = 'High';     $stCls = 'danger'; }
                        elseif ($sys >= 130 || $dia >= 80) { $stText = 'Elevated'; $stCls = 'warning'; }
                        else                               { $stText = 'Normal';   $stCls = 'success'; }
                    @endphp
                    <tr>
                        <td><span class="fw-semibold text-danger">{{ $r->systolic }}</span> <small class="text-muted">mmHg</small></td>
                        <td><span class="fw-semibold text-primary">{{ $r->diastolic }}</span> <small class="text-muted">mmHg</small></td>
                        <td><span class="badge bg-{{ $stCls }}-subtle text-{{ $stCls }} border border-{{ $stCls }}-subtle">{{ $stText }}</span></td>
                        <td class="small">
                            {{ \Carbon\Carbon::parse($r->recorded_at)->format('d M Y H:i') }}
                            @if($r->source === 'admission')
                                <span class="badge bg-secondary ms-1" style="font-size:.65rem;">Admission</span>
                            @elseif(in_array($r->source, ['prev_admission','prev_doctor']))
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle ms-1" style="font-size:.65rem;">{{ $r->visit_label }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if(! $bpReadonly && $r->source === 'doctor' && $r->id)
                                <form method="POST"
                                      action="{{ route('clinical.doctor.bp.delete', [$unitView->id, $r->id]) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('Delete this reading?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1">
                                        <i class="bi bi-trash3" style="font-size:.7rem;"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted small py-3">No readings recorded yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif
</div>

@push('scripts')
@if($bpAll->isNotEmpty() && $showChart)
<script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
<script>
(function () {
    var readings = @json($bpChartData);

    var ctx = document.getElementById('bp-chart');
    if (ctx) {
        // Points from previous visits are shown muted against this visit's own
        var pointColors = readings.map(function (r) {
            return (r.source === 'doctor' || r.source === 'admission')
                ? 'rgb(220,53,69)' : 'rgba(220,53,69,.4)';
        });
        var pointColorsDia = readings.map(function (r) {
            return (r.source === 'doctor' || r.source === 'admission')
                ? 'rgb(13,110,253)' : 'rgba(13,110,253,.4)';
        });

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: readings.map(function (r) { return r.label; }),
                datasets: [
                    {
                        label: 'Systolic',
                        data: readings.map(function (r) { return r.systolic; }),
                        borderColor: 'rgb(220,53,69)',
                        backgroundColor: 'rgba(220,53,69,.08)',
                        pointBackgroundColor: pointColors,
                        pointRadius: 5,
                        tension: 0.3,
                        fill: false,
                    },
                    {
                        label: 'Diastolic',
                        data: readings.map(function (r) { return r.diastolic; }),
                        borderColor: 'rgb(13,110,253)',
                        backgroundColor: 'rgba(13,110,253,.08)',
                        pointBackgroundColor: pointColorsDia,
                        pointRadius: 5,
                        tension: 0.3,
                        fill: false,
                    },
                ],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top', labels: { font: { size: 11 }, boxWidth: 14 } },
                    tooltip: {
                        callbacks: {
                            title: function (items) {
                                var r = readings[items[0].dataIndex];
                                return r.sublabel ? r.sublabel + '  (' + r.label + ')' : r.label;
                            },
                            label: function (item) {
                                return item.dataset.label + ': ' + item.raw + ' mmHg';
                            },
                        },
                    },
                },
                scales: {
                    y: {
                        min: 40, max: 220,
                        title: { display: true, text: 'mmHg', font: { size: 11 } },
                    },
                },
            },
        });
    }
})();
</script>
@endif

@if($showChart && $showTable)
<script>
(function () {
    var chartBtn = document.getElementById('bp-chart-btn');
    var tableBtn = document.getElementById('bp-table-btn');
    var chartEl  = document.getElementById('bp-chart-view');
    var tableEl  = document.getElementById('bp-table-view');
    if (!chartBtn || !tableBtn || !chartEl || !tableEl) return;

    chartBtn.onclick = function () {
        chartEl.style.display = '';
        tableEl.style.display = 'none';
        this.classList.add('active');
        tableBtn.classList.remove('active');
    };
    tableBtn.onclick = function () {
        tableEl.style.display = '';
        chartEl.style.display = 'none';
        this.classList.add('active');
        chartBtn.classList.remove('active');
    };
})();
</script>
@endif
@endpush
@endif

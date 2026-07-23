@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Statistics')

@push('styles')
    @include('clinical.ortho._styles')
    <style>
        .stat-wrap { max-width: 1160px; margin: 0 auto; }

        /* KPI tiles */
        .kpi-row { display: grid; grid-template-columns: repeat(5, 1fr); gap: .75rem; margin-bottom: 1.25rem; }
        .kpi {
            background: #fff; border: 1px solid #eef1f6; border-radius: .9rem;
            padding: .95rem 1rem; box-shadow: 0 1px 3px rgba(16,32,64,.05);
            position: relative; overflow: hidden;
        }
        .kpi .kpi-ic {
            width: 2rem; height: 2rem; border-radius: .55rem; display: flex;
            align-items: center; justify-content: center; font-size: 1rem; margin-bottom: .5rem;
        }
        .kpi .kpi-val { font-size: 1.65rem; font-weight: 800; line-height: 1; color: #0f172a; }
        .kpi .kpi-lbl { font-size: .72rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; margin-top: .25rem; }
        .kpi .kpi-sub { font-size: .72rem; color: #94a3b8; margin-top: .15rem; }

        /* Chart cards */
        .viz-card {
            background: #fff; border: 1px solid #eef1f6; border-radius: .9rem;
            box-shadow: 0 1px 3px rgba(16,32,64,.05); height: 100%;
        }
        .viz-head { padding: .85rem 1.1rem .4rem; }
        .viz-head h2 { font-size: .92rem; font-weight: 700; color: #0f172a; margin: 0; }
        .viz-head p  { font-size: .74rem; color: #94a3b8; margin: .1rem 0 0; }
        .viz-body { padding: .4rem 1.1rem 1.1rem; }
        .viz-canvas { position: relative; height: 240px; }
        .viz-canvas.short { height: 200px; }
        .viz-empty { color: #94a3b8; font-size: .82rem; text-align: center; padding: 2.5rem 0; }

        /* Featured callout (longest waiter / postponed) */
        .callout {
            border-radius: .7rem; padding: .7rem .85rem; display: flex; align-items: center; gap: .7rem;
            font-size: .82rem;
        }
        .callout .co-ic { width: 2.1rem; height: 2.1rem; border-radius: .5rem; display: flex;
                          align-items: center; justify-content: center; font-size: 1.05rem; flex-shrink: 0; }
        .callout .co-big { font-weight: 800; font-size: 1.1rem; }
        .callout-wait { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
        .callout-pp   { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }

        .mini-stat { display: flex; align-items: baseline; gap: .4rem; }
        .mini-stat .ms-v { font-size: 1.35rem; font-weight: 800; color: #0f172a; }
        .mini-stat .ms-l { font-size: .74rem; color: #64748b; }

        /* Date range selector */
        .date-range-bar {
            display: flex; align-items: center; gap: .75rem; flex-wrap: wrap;
            background: #fff; border: 1px solid #eef1f6; border-radius: .9rem;
            padding: .55rem .85rem; margin-bottom: 1.25rem; box-shadow: 0 1px 3px rgba(16,32,64,.05);
        }
        .dr-label { font-size: .74rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .03em; }
        .dr-presets { display: flex; gap: .35rem; flex-wrap: wrap; }
        .dr-preset {
            font-size: .77rem; font-weight: 600; padding: .28rem .7rem; border-radius: 2rem;
            border: 1px solid #e2e8f0; color: #475569; background: #fff; text-decoration: none;
        }
        .dr-preset:hover { background: #f1f5f9; color: #1c3561; }
        .dr-preset.active { background: var(--c); border-color: var(--c); color: #fff; }
        .dr-fields { display: flex; align-items: center; gap: .4rem; margin-left: auto; flex-wrap: wrap; }
        .dr-fields label { font-size: .74rem; color: #64748b; font-weight: 600; margin: 0; }
        .dr-fields input[type=date] { font-size: .8rem; padding: .25rem .5rem; border: 1px solid #e2e8f0; border-radius: .4rem; }
        .dr-count { font-size: .76rem; color: #94a3b8; font-weight: 600; white-space: nowrap; }

        @media (max-width: 991.98px) { .kpi-row { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 575.98px) {
            .viz-canvas { height: 220px; }
            .dr-fields { margin-left: 0; }
        }
    </style>
@endpush

@section('content')
@php $k = $stats['kpi']; @endphp

<div class="stat-wrap">

    {{-- Banner --}}
    <div class="role-banner">
        <div class="d-flex align-items-center justify-content-between position-relative flex-wrap gap-2" style="z-index:1;">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('clinical.show', $unitView->id) }}"
                   class="banner-back rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-white"
                   title="Back to register" aria-label="Back to register">
                    <i class="bi bi-arrow-left" style="font-size:1.1rem;"></i>
                </a>
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:3rem;height:3rem;background:rgba(255,255,255,.18);">
                    <i class="bi bi-bar-chart-line-fill" style="font-size:1.4rem;color:white;"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-0 text-white">Surgery Register Statistics</h5>
                    <p class="mb-0 small text-white" style="opacity:.82;">
                        <i class="bi bi-building me-1"></i>{{ $unitView->unit->name }}
                        <span class="banner-inst"><span class="mx-2" style="opacity:.5;">·</span>{{ now()->format('d M Y') }}</span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Filters: arthroplasty type + date range ───────────────────────── --}}
    @php
        $statsRoute = route('clinical.ortho.statistics', $unitView->id);
        $today = now()->toDateString();
        $mFrom = now()->startOfMonth()->toDateString();
        $yFrom = now()->startOfYear()->toDateString();
        $isAll   = !$from && !$to;
        $isMonth = $from === $mFrom && $to === $today;
        $isYear  = $from === $yFrom && $to === $today;

        // A filter link keeps whatever else is already applied.
        $dateQS = array_filter(['from' => $from, 'to' => $to]);           // carried by the type links
        $typeQS = $type ? ['type' => $type] : [];                          // carried by the date links
        $qs = fn (array $p) => $p ? '?' . http_build_query($p) : '';
    @endphp

    {{-- Type filter — re-scopes every figure on the page --}}
    <div class="date-range-bar" style="margin-bottom:.75rem;">
        <span class="dr-label"><i class="bi bi-hexagon-fill me-1"></i>Type</span>
        <div class="dr-presets">
            <a href="{{ $statsRoute . $qs($dateQS) }}" class="dr-preset {{ !$type ? 'active' : '' }}">All types</a>
            @foreach(\App\Models\SurgeryCase::TYPES as $t)
                <a href="{{ $statsRoute . $qs(array_merge($dateQS, ['type' => $t])) }}"
                   class="dr-preset {{ $type === $t ? 'active' : '' }}">{{ $t }}</a>
            @endforeach
        </div>
    </div>

    {{-- Date range --}}
    <form method="GET" action="{{ $statsRoute }}" class="date-range-bar">
        @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        <div class="dr-presets">
            <a href="{{ $statsRoute . $qs($typeQS) }}" class="dr-preset {{ $isAll ? 'active' : '' }}">All time</a>
            <a href="{{ $statsRoute . $qs(array_merge(['from' => $mFrom, 'to' => $today], $typeQS)) }}" class="dr-preset {{ $isMonth ? 'active' : '' }}">This month</a>
            <a href="{{ $statsRoute . $qs(array_merge(['from' => $yFrom, 'to' => $today], $typeQS)) }}" class="dr-preset {{ $isYear ? 'active' : '' }}">This year</a>
        </div>
        <div class="dr-fields">
            <label for="drFrom">From</label>
            <input type="date" id="drFrom" name="from" value="{{ $from }}" max="{{ $today }}">
            <label for="drTo">To</label>
            <input type="date" id="drTo" name="to" value="{{ $to }}" max="{{ $today }}">
            <button type="submit" class="btn btn-sm fw-semibold" style="background:var(--c);color:#fff;border-radius:.5rem;">
                <i class="bi bi-funnel me-1"></i>Apply
            </button>
            <span class="dr-count">
                {{ $k['total'] }} case{{ $k['total'] === 1 ? '' : 's' }}{{ $type ? ' · '.$type : '' }} · by registration date
            </span>
        </div>
    </form>

    @if($k['total'] === 0)
        <div class="viz-card"><div class="viz-empty py-5">
            <i class="bi bi-clipboard-x d-block mb-2" style="font-size:2rem;opacity:.4;"></i>
            @if($from || $to || $type)
                No {{ $type ? $type.' ' : '' }}cases match this filter. Try widening the date range or choose <strong>All types</strong>.
            @else
                No surgery cases registered in this unit yet.
            @endif
        </div></div>
    @else

    {{-- ── KPI tiles ─────────────────────────────────────────────────────── --}}
    <div class="kpi-row">
        <div class="kpi">
            <div class="kpi-ic" style="background:#eef2ff;color:#4f46e5;"><i class="bi bi-clipboard2-pulse-fill"></i></div>
            <div class="kpi-val">{{ $k['total'] }}</div>
            <div class="kpi-lbl">Total cases</div>
            <div class="kpi-sub">Avg age {{ $k['avgAge'] ?? '—' }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-ic" style="background:#dcfce7;color:#16a34a;"><i class="bi bi-check-circle-fill"></i></div>
            <div class="kpi-val">{{ $k['done'] }}</div>
            <div class="kpi-lbl">Surgeries done</div>
            <div class="kpi-sub">{{ $k['total'] ? round($k['done'] / $k['total'] * 100) : 0 }}% of register</div>
        </div>
        <div class="kpi">
            <div class="kpi-ic" style="background:#fef3c7;color:#d97706;"><i class="bi bi-hourglass-split"></i></div>
            <div class="kpi-val">{{ $k['pending'] }}</div>
            <div class="kpi-lbl">Pending</div>
            <div class="kpi-sub">Avg wait {{ $k['avgPendingWait'] !== null ? $k['avgPendingWait'].' d' : '—' }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-ic" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-calendar-x-fill"></i></div>
            <div class="kpi-val">{{ $k['postponed'] }}</div>
            <div class="kpi-lbl">Postponed</div>
            <div class="kpi-sub">{{ $k['postponeEvents'] }} postponement{{ $k['postponeEvents'] === 1 ? '' : 's' }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-ic" style="background:#e0e7ff;color:#4338ca;"><i class="bi bi-arrow-repeat"></i></div>
            <div class="kpi-val">{{ $k['revisionRate'] }}%</div>
            <div class="kpi-lbl">Revisions</div>
            <div class="kpi-sub">Median wait to op {{ $k['medianDoneWait'] !== null ? $k['medianDoneWait'].' d' : '—' }}</div>
        </div>
    </div>

    {{-- ── Row 1: composition donuts ─────────────────────────────────────── --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-4 col-md-6">
            <div class="viz-card">
                <div class="viz-head"><h2>Arthroplasty type</h2><p>Register composition</p></div>
                <div class="viz-body"><div class="viz-canvas short"><canvas id="cType"></canvas></div></div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="viz-card">
                <div class="viz-head"><h2>Sex</h2><p>Patient distribution</p></div>
                <div class="viz-body"><div class="viz-canvas short"><canvas id="cSex"></canvas></div></div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="viz-card">
                <div class="viz-head"><h2>New vs revision</h2><p>Surgery category</p></div>
                <div class="viz-body"><div class="viz-canvas short"><canvas id="cCat"></canvas></div></div>
            </div>
        </div>
    </div>

    {{-- ── Row 2: age + waiting time (featured) ──────────────────────────── --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="viz-card">
                <div class="viz-head"><h2>Age distribution</h2><p>Patients by age band</p></div>
                <div class="viz-body"><div class="viz-canvas"><canvas id="cAge"></canvas></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="viz-card">
                <div class="viz-head">
                    <h2>Waiting time for surgery</h2>
                    <p>How long pending patients have waited since registration</p>
                </div>
                <div class="viz-body">
                    @if($stats['wait']['longest'])
                        <div class="callout callout-wait mb-3">
                            <div class="co-ic" style="background:#dbeafe;"><i class="bi bi-clock-history"></i></div>
                            <div class="flex-grow-1">
                                Longest wait — <strong>{{ $stats['wait']['longest']['name'] }}</strong>
                                <span class="text-muted">({{ $stats['wait']['longest']['reg'] }})</span>
                            </div>
                            <div class="co-big">{{ $stats['wait']['longest']['days'] }}<span style="font-size:.7rem;font-weight:600;"> d</span></div>
                        </div>
                    @endif
                    <div class="viz-canvas" style="height:190px;"><canvas id="cWait"></canvas></div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Row 3: postponements (featured) + implants ────────────────────── --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="viz-card">
                <div class="viz-head"><h2>Postponement reasons</h2><p>Why surgeries were put off</p></div>
                <div class="viz-body">
                    <div class="callout callout-pp mb-3">
                        <div class="co-ic" style="background:#fef3c7;"><i class="bi bi-calendar-x-fill"></i></div>
                        <div class="flex-grow-1">
                            <span class="co-big">{{ $k['postponed'] }}</span> case{{ $k['postponed'] === 1 ? '' : 's' }} postponed
                            <span class="text-muted">· {{ $k['postponeEvents'] }} event{{ $k['postponeEvents'] === 1 ? '' : 's' }}</span>
                        </div>
                    </div>
                    @if(!empty($stats['postpone']['reasons']))
                        <div class="viz-canvas" style="height:190px;"><canvas id="cPostpone"></canvas></div>
                    @else
                        <div class="viz-empty">No postponements recorded.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="viz-card">
                <div class="viz-head"><h2>Implants</h2><p>Fixation / implant detail</p></div>
                <div class="viz-body">
                    @if(!empty($stats['implants']))
                        <div class="viz-canvas"><canvas id="cImplant"></canvas></div>
                    @else
                        <div class="viz-empty">No implant details recorded.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ── Row 4: comorbidities + side/anticoag ──────────────────────────── --}}
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="viz-card">
                <div class="viz-head"><h2>Comorbidities</h2><p>Prevalence across the register</p></div>
                <div class="viz-body">
                    @if(!empty($stats['comorbidities']))
                        <div class="viz-canvas"><canvas id="cComorb"></canvas></div>
                    @else
                        <div class="viz-empty">No comorbidities recorded.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="viz-card h-100">
                <div class="viz-head"><h2>At a glance</h2><p>Side &amp; anticoagulation</p></div>
                <div class="viz-body">
                    <div class="d-flex justify-content-around text-center mb-3">
                        <div>
                            <div class="mini-stat justify-content-center"><span class="ms-v">{{ $stats['side']['Left'] ?? 0 }}</span></div>
                            <div class="ms-l"><span class="side-badge side-left me-1" style="width:1rem;height:1rem;">L</span>Left</div>
                        </div>
                        <div>
                            <div class="mini-stat justify-content-center"><span class="ms-v">{{ $stats['side']['Right'] ?? 0 }}</span></div>
                            <div class="ms-l"><span class="side-badge side-right me-1" style="width:1rem;height:1rem;">R</span>Right</div>
                        </div>
                    </div>
                    <div class="callout" style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;">
                        <div class="co-ic" style="background:#fee2e2;"><i class="bi bi-droplet-half"></i></div>
                        <div class="flex-grow-1">On anticoagulants</div>
                        <div class="co-big">{{ $stats['anticoag'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
@if($k['total'] > 0)
<script>
(function () {
    const S = @json($stats);

    // Validated colorblind-safe categorical palette (fixed order, never cycled).
    const CAT = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#4a3aa7', '#e34948'];
    const INK = '#334155', MUTE = '#94a3b8', GRID = '#eef1f6';

    Chart.defaults.font.family = "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif";
    Chart.defaults.color = INK;

    const el = id => { const c = document.getElementById(id); return c && c.getContext('2d'); };

    // ── Draw values on the marks so they read at a glance, not only on hover ──
    const barValues = {
        id: 'barValues',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            const horizontal = chart.options.indexAxis === 'y';
            chart.getDatasetMeta(0).data.forEach((mark, i) => {
                const v = chart.data.datasets[0].data[i];
                if (!v) return;
                ctx.save();
                ctx.fillStyle = INK;
                ctx.font = '700 11px system-ui, sans-serif';
                if (horizontal) {
                    ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
                    ctx.fillText(v, mark.x + 6, mark.y);
                } else {
                    ctx.textAlign = 'center'; ctx.textBaseline = 'bottom';
                    ctx.fillText(v, mark.x, mark.y - 4);
                }
                ctx.restore();
            });
        },
    };

    const arcValues = {
        id: 'arcValues',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            chart.getDatasetMeta(0).data.forEach((arc, i) => {
                const v = chart.data.datasets[0].data[i];
                if (!v) return;
                const p = arc.tooltipPosition();
                ctx.save();
                ctx.fillStyle = '#fff';
                ctx.font = '700 12px system-ui, sans-serif';
                ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.shadowColor = 'rgba(0,0,0,.4)'; ctx.shadowBlur = 3;
                ctx.fillText(v, p.x, p.y);
                ctx.restore();
            });
        },
    };

    function donut(id, obj) {
        const ctx = el(id); if (!ctx) return;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(obj),
                datasets: [{ data: Object.values(obj), backgroundColor: CAT, borderColor: '#fff', borderWidth: 2 }],
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '58%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, boxHeight: 12, padding: 12, font: { size: 12 } } },
                    tooltip: { callbacks: { label: c => ` ${c.label}: ${c.parsed}` } },
                },
            },
            plugins: [arcValues],
        });
    }

    function bar(id, obj, color, horizontal) {
        const ctx = el(id); if (!ctx) return;
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: Object.keys(obj),
                datasets: [{ data: Object.values(obj), backgroundColor: color,
                             borderRadius: 4, maxBarThickness: 34 }],
            },
            options: {
                indexAxis: horizontal ? 'y' : 'x',
                responsive: true, maintainAspectRatio: false,
                layout: { padding: horizontal ? { right: 28 } : { top: 18 } },
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ` ${c.parsed[horizontal ? 'x' : 'y']}` } } },
                scales: {
                    x: { grid: { display: !horizontal, color: GRID, drawBorder: false }, ticks: { color: MUTE, precision: 0 }, beginAtZero: true },
                    y: { grid: { display: horizontal, color: GRID, drawBorder: false }, ticks: { color: MUTE, precision: 0 }, beginAtZero: true },
                },
            },
            plugins: [barValues],
        });
    }

    donut('cType', S.type);
    donut('cSex',  S.sex);
    donut('cCat',  S.category);

    bar('cAge',  S.age,  '#2a78d6', false);
    bar('cWait', S.wait.bands, '#0d9488', false);
    if (S.postpone.reasons && Object.keys(S.postpone.reasons).length) bar('cPostpone', S.postpone.reasons, '#f59e0b', true);
    if (S.implants && Object.keys(S.implants).length)                 bar('cImplant',  S.implants, '#4f46e5', true);
    if (S.comorbidities && Object.keys(S.comorbidities).length)       bar('cComorb',   S.comorbidities, '#7c3aed', true);
})();
</script>
@endif
@endpush

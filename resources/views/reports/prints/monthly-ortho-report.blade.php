<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Arthroplasty Register — {{ $unit->name }} — {{ $monthName }} {{ $year }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: "Times New Roman", Times, Georgia, serif;
            font-size: 10.5pt;
            color: #000;
            background: #d9d9d9;
            padding: 16px;
        }

        /* ── Paper: A4 landscape, tight margins for a dense register sheet ── */
        .page {
            background: #fff;
            width: 297mm;
            min-height: 210mm;
            margin: 0 auto;
            padding: 10mm 12mm 12mm;
            box-shadow: 0 2px 14px rgba(0,0,0,.25);
            position: relative;
        }

        /* ── Letterhead ── */
        .letterhead { text-align: center; }
        .letterhead .inst {
            font-size: 16pt; font-weight: bold; text-transform: uppercase;
            letter-spacing: .04em; line-height: 1.1;
        }
        .letterhead .inst-sub { font-size: 9.5pt; margin-top: 1px; }
        .letterhead .doc-title {
            font-size: 12.5pt; font-weight: bold; text-transform: uppercase;
            letter-spacing: .08em; margin-top: 6px; text-decoration: underline;
            text-underline-offset: 3px;
        }
        .rule-double {
            border-top: 2px solid #000; border-bottom: 1px solid #000; height: 3px;
            margin: 5px 0 6px;
        }

        /* ── Meta line (unit / period / prepared) ── */
        .meta {
            display: flex; justify-content: space-between; flex-wrap: wrap;
            font-size: 10pt; margin-bottom: 6px;
        }
        .meta span strong { font-weight: bold; }

        /* ── Register table ── */
        table.register {
            width: 100%; border-collapse: collapse; font-size: 8pt;
            table-layout: fixed;
        }
        table.register th, table.register td {
            border: 1px solid #000; padding: 2px 3px; vertical-align: top;
            overflow-wrap: break-word;
        }
        table.register thead th {
            background: #e8e8e8; text-align: center; font-weight: bold;
            font-size: 7.5pt; line-height: 1.15; text-transform: uppercase;
            letter-spacing: .01em;
        }
        table.register td.c { text-align: center; }
        table.register td.reg { font-weight: bold; white-space: nowrap; }
        table.register td.name { font-weight: bold; }
        table.register tbody tr { page-break-inside: avoid; }
        .muted { color: #555; }
        .done  { font-weight: bold; }
        .flag  { font-style: italic; }

        /* Column widths (of 100%) tuned so a wide register fits one landscape page. */
        col.w-no    { width: 3%; }
        col.w-reg   { width: 8%; }
        col.w-name  { width: 13%; }
        col.w-as    { width: 5%; }
        col.w-clinic{ width: 6%; }
        col.w-proc  { width: 6%; }
        col.w-side  { width: 5%; }
        col.w-ind   { width: 13%; }
        col.w-como  { width: 11%; }
        col.w-bg    { width: 4%; }
        col.w-imp   { width: 9%; }
        col.w-stat  { width: 8%; }
        col.w-rem   { width: 9%; }

        .empty-note { font-size: 10pt; font-style: italic; padding: 14px 2px; text-align: center; }

        /* ── Foot: legend + signatures, kept tight to the table ── */
        .legend { font-size: 7.5pt; margin-top: 4px; color: #333; }
        .sign-row {
            display: flex; justify-content: space-between; margin-top: 26px;
            font-size: 10pt;
        }
        .sign-cell { width: 33%; }
        .sign-cell .line { border-top: 1px solid #000; padding-top: 2px; margin-top: 30px; }
        .sign-cell .who { font-weight: bold; }
        .sign-cell .sub { font-size: 9pt; }
        .sign-cell.right { text-align: right; }
        .sign-cell.right .line { margin-left: auto; width: 80%; }

        .page-foot {
            margin-top: 10px; padding-top: 3px; border-top: 1px solid #999;
            display: flex; justify-content: space-between; font-size: 8pt; color: #666;
        }

        @media print {
            @page { size: A4 landscape; margin: 8mm; }
            body { background: none; padding: 0; }
            .page { box-shadow: none; margin: 0; width: 100%; min-height: 0; padding: 0; }
            .no-print { display: none !important; }
            thead { display: table-header-group; }
        }

        .print-bar {
            max-width: 297mm; margin: 0 auto 12px; display: flex; align-items: center;
            gap: 10px; font-family: Arial, sans-serif;
        }
        .print-bar button {
            font-family: Arial, sans-serif; font-size: 13px; padding: 7px 20px;
            border: none; border-radius: 5px; cursor: pointer; font-weight: 600;
        }
        .btn-print { background: #333; color: #fff; }
        .btn-close-tab { background: #e9ecef; color: #333; }
    </style>
</head>
<body>

    <div class="print-bar no-print">
        <button class="btn-print" onclick="window.print()">&#128438; Print / Save as PDF</button>
        <button class="btn-close-tab" onclick="window.close()">&#215; Close</button>
        <span style="margin-left:auto; font-size:11px; color:#666;">Preview — print or save as PDF (landscape)</span>
    </div>

    @php
        $typeFull = ['THR' => 'Total Hip Replacement', 'TKR' => 'Total Knee Replacement', 'TSR' => 'Total Shoulder Replacement'];
        $sexLetter = fn ($g) => match ($g) { 'male' => 'M', 'female' => 'F', default => '—' };
        $ageSex = function ($p) use ($sexLetter) {
            $age = $p?->computed_age;
            return ($age !== null ? $age : '—') . '/' . $sexLetter($p?->gender);
        };
        $listOrDash = function ($items, $other = null) {
            $items = array_filter((array) $items);
            if ($other) $items[] = $other;
            return $items ? implode(', ', $items) : '—';
        };
    @endphp

    <div class="page">

        {{-- ══ LETTERHEAD ══ --}}
        <div class="letterhead">
            <div class="inst">{{ $institution?->name ?? ($unit?->institution?->name ?? 'Health Institution') }}</div>
            @if($institution?->address)
                <div class="inst-sub">{{ $institution->address }}@if($institution?->phone) &nbsp;·&nbsp; Tel: {{ $institution->phone }} @endif</div>
            @endif
            <div class="doc-title">{{ $monthName }}/{{ $year }} &mdash; Arthroplasty Register &mdash; {{ $unit->name }}</div>
        </div>
        <div class="rule-double"></div>

        {{-- ══ META ══ --}}
        <div class="meta">
            <span><strong>Unit:</strong> {{ $unit->name }}</span>
            <span><strong>For the month of:</strong> {{ $monthName }} {{ $year }}</span>
            <span><strong>Total cases on register:</strong> {{ $cases->count() }}</span>
        </div>

        {{-- ══ REGISTER TABLE ══ --}}
        @if($cases->isEmpty())
            <div class="empty-note">No arthroplasty cases are recorded on this register as at {{ $monthEnd->format('d M Y') }}.</div>
        @else
            <table class="register">
                <colgroup>
                    <col class="w-no"><col class="w-reg"><col class="w-name"><col class="w-as">
                    <col class="w-clinic"><col class="w-proc"><col class="w-side"><col class="w-ind">
                    <col class="w-como"><col class="w-bg"><col class="w-imp"><col class="w-stat"><col class="w-rem">
                </colgroup>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Reg. No</th>
                        <th>Name of Patient</th>
                        <th>Age/ Sex</th>
                        <th>Clinic No</th>
                        <th>Procedure</th>
                        <th>Side</th>
                        <th>Indication</th>
                        <th>Co-morbidities</th>
                        <th>Blood Grp</th>
                        <th>Implant</th>
                        <th>Status</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cases as $i => $c)
                        @php
                            $type = $c->arthroplasty_type;
                            $proc = $type . ($c->surgery_category === 'revision' ? ' (Rev)' : '');
                            $como = $listOrDash($c->comorbidities, $c->comorbidity_other);
                            $remarks = $c->remarks();
                        @endphp
                        <tr>
                            <td class="c">{{ $i + 1 }}</td>
                            <td class="reg">{{ $c->reg_no }}</td>
                            <td class="name">
                                {{ $c->patient?->name ?? '—' }}
                                @if($c->is_priority) <span class="flag">(Priority)</span> @endif
                            </td>
                            <td class="c">{{ $ageSex($c->patient) }}</td>
                            <td class="c">{{ $c->clinic_no ?: '—' }}</td>
                            <td class="c">{{ $proc }}</td>
                            <td class="c">{{ $c->side ? ucfirst($c->side) : '—' }}</td>
                            <td>{{ $c->indication ?: '—' }}</td>
                            <td>{{ $como }}</td>
                            <td class="c">{{ $c->blood_group ?: '—' }}</td>
                            <td>{{ $c->implant_detail ?: '—' }}</td>
                            <td class="c">
                                @if($c->surgery_done && $c->surgery_date)
                                    <span class="done">Operated</span><br>{{ $c->surgery_date->format('d/m/Y') }}
                                @else
                                    <span class="muted">Awaiting</span>
                                @endif
                            </td>
                            <td class="flag">{{ $remarks ? implode('; ', $remarks) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="legend">
                <strong>Key:</strong>
                THR — Total Hip Replacement &nbsp;·&nbsp; TKR — Total Knee Replacement &nbsp;·&nbsp; TSR — Total Shoulder Replacement &nbsp;·&nbsp;
                (Rev) — Revision surgery. &nbsp; M — Male, F — Female.
            </div>
        @endif

        {{-- ══ SIGNATURES ══ --}}
        <div class="sign-row">
            <div class="sign-cell">
                <div class="line">
                    <div class="who">Prepared by</div>
                    <div class="sub">{{ $doctor->designation ? $doctor->designation . ' ' : '' }}{{ $doctor->name }}</div>
                    @if($doctor->registration_no)<div class="sub">Reg. No: {{ $doctor->registration_no }}</div>@endif
                    <div class="sub">Date: {{ $printDate }}</div>
                </div>
            </div>
            <div class="sign-cell right">
                <div class="line">
                    <div class="who">Consultant Orthopaedic Surgeon</div>
                    <div class="sub">Signature &amp; Official Stamp</div>
                    <div class="sub">{{ $unit->name }}</div>
                </div>
            </div>
        </div>

        {{-- ══ FOOTER ══ --}}
        <div class="page-foot">
            <span>{{ $institution?->name ?? 'Health Institution' }} — Arthroplasty Register</span>
            <span>Generated: {{ $printDate }}</span>
        </div>

    </div>

    <script>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 600);
        });
    </script>
</body>
</html>

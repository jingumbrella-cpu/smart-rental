<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: dejavusans, notosanskhmer, sans-serif; font-size: 9.5pt; color: #1e293b; line-height: 1.5; }
    .banner { border-bottom: 2.5pt solid #312e81; padding-bottom: 8pt; margin-bottom: 12pt; }
    .banner td { border: none; padding: 0; vertical-align: top; }
    .company-km { font-size: 13.5pt; font-weight: bold; color: #1e1b4b; }
    .company-en { font-size: 10pt; color: #4f46e5; font-weight: bold; }
    .muted { font-size: 8.5pt; color: #64748b; }
    .doc-title { font-size: 13pt; font-weight: bold; color: #312e81; text-align: right; }
    .kpi-table { width: 100%; border-collapse: separate; border-spacing: 5pt; margin: 6pt -5pt 12pt; }
    .kpi-box { background: #f8fafc; border: 0.8pt solid #cbd5e1; border-top: 2.5pt solid #4f46e5; padding: 7pt 9pt; width: 25%; }
    .kpi-box.green { border-top-color: #059669; }
    .kpi-box.amber { border-top-color: #d97706; }
    .kpi-box.sky { border-top-color: #0284c7; }
    .kpi-label { font-size: 7.8pt; color: #64748b; }
    .kpi-val { font-size: 13pt; font-weight: bold; color: #0f172a; margin-top: 2pt; }
    h3 { font-size: 10.5pt; color: #312e81; border-bottom: 0.8pt solid #cbd5e1; padding-bottom: 2pt; margin: 12pt 0 5pt; }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 10pt; font-size: 8.8pt; }
    table.data th { background: #312e81; color: #ffffff; padding: 5.5pt 6pt; text-align: left; border: 0.5pt solid #312e81; }
    table.data td { padding: 5pt 6pt; border: 0.5pt solid #cbd5e1; }
    .right { text-align: right; }
    .center { text-align: center; }
    .sig-table { width: 100%; margin-top: 28pt; border-collapse: collapse; page-break-inside: avoid; }
    .sig-table td { width: 50%; text-align: center; vertical-align: top; padding: 0 18pt; border: none; }
    .sig-role { font-weight: bold; font-size: 9.8pt; color: #0f172a; }
    .sig-sub { font-size: 8.2pt; color: #64748b; }
    .sig-space { height: 48pt; }
    .sig-line { border-top: 0.8pt solid #334155; padding-top: 4pt; font-size: 9pt; color: #334155; }
</style>
</head>
<body>
    <table class="banner" width="100%">
        <tr>
            <td style="width:62%;">
                <div class="company-km">{{ config('rental.company.name_km') }}</div>
                <div class="company-en">{{ config('rental.company.name') }}</div>
                <div class="muted">{{ config('rental.company.address') }} | Tel: {{ config('rental.company.phone') }}</div>
            </td>
            <td style="width:38%;">
                <div class="doc-title">របាយការណ៍ប្រចាំថ្ងៃ<br><span style="font-size:10pt;">DAILY OPERATIONAL REPORT</span></div>
                <div class="muted right">កាលបរិច្ឆេទ / Date: <strong>{{ $date }}</strong></div>
                <div class="muted right">អគារ / Building: <strong>{{ $building ? $building->code . ' - ' . $building->name : 'ទាំងអស់ (All)' }}</strong></div>
            </td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td class="kpi-box">
                <div class="kpi-label">បន្ទប់មានអ្នកជួល / សរុប</div>
                <div class="kpi-val">{{ $summary['occupied_rooms'] }} / {{ $summary['total_rooms'] }}</div>
                <div class="muted">ទំនេរ: {{ $summary['available_rooms'] }} | ជួសជុល: {{ $summary['maintenance_rooms'] }}</div>
            </td>
            <td class="kpi-box sky">
                <div class="kpi-label">ចូលថ្មី / ចាកចេញ (In / Out)</div>
                <div class="kpi-val">+{{ $checkIns->count() }} / -{{ $checkOuts->count() }}</div>
                <div class="muted">ប្រចាំថ្ងៃ {{ $date }}</div>
            </td>
            <td class="kpi-box green">
                <div class="kpi-label">ចំណូលអនុម័តថ្ងៃនេះ</div>
                <div class="kpi-val">${{ number_format($summary['payments_approved_total'], 2) }}</div>
                <div class="muted">Slip រង់ចាំ: {{ $summary['pending_slips_count'] }}</div>
            </td>
            <td class="kpi-box amber">
                <div class="kpi-label">សំណើជួសជុលថ្មី / កំពុងបើក</div>
                <div class="kpi-val">{{ $ticketsToday->count() }} / {{ $summary['open_tickets_total'] }}</div>
                <div class="muted">Maintenance Tickets</div>
            </td>
        </tr>
    </table>

    <h3>១. អ្នកមកជួលថ្មី (New Check-Ins — {{ $checkIns->count() }})</h3>
    <table class="data">
        <thead><tr><th>លេខកុងត្រា</th><th>បន្ទប់</th><th>អ្នកជួល</th><th>ទូរស័ព្ទ</th><th class="right">ថ្លៃជួល/ខែ</th></tr></thead>
        <tbody>
            @forelse ($checkIns as $c)
                <tr>
                    <td>{{ $c->contract_no }}</td>
                    <td>{{ $c->room?->full_label }}</td>
                    <td>{{ $c->tenant?->full_name }}</td>
                    <td>{{ $c->tenant?->phone }}</td>
                    <td class="right">${{ number_format((float) $c->monthly_rent, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="center muted">គ្មានអ្នកមកជួលថ្មីនៅថ្ងៃនេះទេ។</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>២. អ្នកចាកចេញ / បញ្ចប់កុងត្រា (Check-Outs — {{ $checkOuts->count() }})</h3>
    <table class="data">
        <thead><tr><th>លេខកុងត្រា</th><th>បន្ទប់</th><th>អ្នកជួល</th><th>ស្ថានភាព</th><th class="right">ថ្ងៃផុតកំណត់</th></tr></thead>
        <tbody>
            @forelse ($checkOuts as $c)
                <tr>
                    <td>{{ $c->contract_no }}</td>
                    <td>{{ $c->room?->full_label }}</td>
                    <td>{{ $c->tenant?->full_name }}</td>
                    <td>{{ strtoupper($c->status) }}</td>
                    <td class="right">{{ optional($c->end_date)->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="center muted">គ្មានអ្នកចាកចេញនៅថ្ងៃនេះទេ។</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>៣. ការបង់ប្រាក់ប្រចាំថ្ងៃ (Payments — {{ $paymentsToday->count() }})</h3>
    <table class="data">
        <thead><tr><th>វិក្កយបត្រ</th><th>បន្ទប់</th><th>អ្នកជួល</th><th>វិធី</th><th>ស្ថានភាព</th><th class="right">ទឹកប្រាក់</th></tr></thead>
        <tbody>
            @forelse ($paymentsToday as $p)
                <tr>
                    <td>{{ $p->invoice?->invoice_no }}</td>
                    <td>{{ $p->invoice?->room?->full_label }}</td>
                    <td>{{ $p->tenant?->full_name ?? '-' }}</td>
                    <td>{{ strtoupper($p->payment_method) }}</td>
                    <td>{{ strtoupper($p->status) }}</td>
                    <td class="right">${{ number_format((float) $p->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center muted">គ្មានការបង់ប្រាក់នៅថ្ងៃនេះទេ។</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>៤. សំណើជួសជុលថ្មី (New Maintenance Tickets — {{ $ticketsToday->count() }})</h3>
    <table class="data">
        <thead><tr><th>លេខសំណើ</th><th>បន្ទប់</th><th>បញ្ហា</th><th>Priority</th><th>ស្ថានភាព</th></tr></thead>
        <tbody>
            @forelse ($ticketsToday as $t)
                <tr>
                    <td>{{ $t->ticket_no }}</td>
                    <td>{{ $t->room?->full_label }}</td>
                    <td>{{ $t->title }}</td>
                    <td>{{ strtoupper($t->priority) }}</td>
                    <td>{{ strtoupper($t->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="center muted">គ្មានសំណើជួសជុលថ្មីនៅថ្ងៃនេះទេ។</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="sig-table">
        <tr>
            <td>
                <div class="sig-role">អ្នករៀបចំ / Prepared By (Staff)</div>
                <div class="sig-sub">កាលបរិច្ឆេទ / Date: {{ now()->format('d / m / Y') }}</div>
                <div class="sig-space"></div>
                <div class="sig-line">ហត្ថលេខា &amp; ឈ្មោះ៖ {{ $preparedBy }}</div>
            </td>
            <td>
                <div class="sig-role">បានពិនិត្យ &amp; ឯកភាព / Building Owner</div>
                <div class="sig-sub">កាលបរិច្ឆេទ / Date: _____ / _____ / ________</div>
                <div class="sig-space"></div>
                <div class="sig-line">ហត្ថលេខា &amp; ឈ្មោះម្ចាស់អគារ</div>
            </td>
        </tr>
    </table>
</body>
</html>

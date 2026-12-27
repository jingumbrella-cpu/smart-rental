<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: dejavusans, notosanskhmer, sans-serif; font-size: 9.2pt; color: #1e293b; line-height: 1.5; }
    .banner { border-bottom: 2.5pt solid #312e81; padding-bottom: 8pt; margin-bottom: 12pt; }
    .banner td { border: none; padding: 0; vertical-align: top; }
    .company-km { font-size: 13.5pt; font-weight: bold; color: #1e1b4b; }
    .company-en { font-size: 10pt; color: #4f46e5; font-weight: bold; }
    .muted { font-size: 8.3pt; color: #64748b; }
    .doc-title { font-size: 13pt; font-weight: bold; color: #312e81; text-align: right; }
    .kpi-table { width: 100%; border-collapse: separate; border-spacing: 5pt; margin: 6pt -5pt 10pt; }
    .kpi-box { background: #f8fafc; border: 0.8pt solid #cbd5e1; border-top: 2.5pt solid #4f46e5; padding: 7pt 9pt; width: 25%; }
    .kpi-box.green { border-top-color: #059669; }
    .kpi-box.rose { border-top-color: #e11d48; }
    .kpi-box.sky { border-top-color: #0284c7; }
    .kpi-label { font-size: 7.8pt; color: #64748b; }
    .kpi-val { font-size: 13pt; font-weight: bold; color: #0f172a; margin-top: 2pt; }
    h3 { font-size: 10.5pt; color: #312e81; border-bottom: 0.8pt solid #cbd5e1; padding-bottom: 2pt; margin: 12pt 0 5pt; }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 9pt; font-size: 8.3pt; }
    table.data th { background: #312e81; color: #ffffff; padding: 5pt 4.5pt; text-align: left; border: 0.5pt solid #312e81; }
    table.data td { padding: 4.5pt 4.5pt; border: 0.5pt solid #cbd5e1; }
    .total-row td { background: #eef2ff; font-weight: bold; }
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
            <td style="width:60%;">
                <div class="company-km">{{ config('rental.company.name_km') }}</div>
                <div class="company-en">{{ config('rental.company.name') }}</div>
                <div class="muted">{{ config('rental.company.address') }} | Tel: {{ config('rental.company.phone') }}</div>
            </td>
            <td style="width:40%;">
                <div class="doc-title">របាយការណ៍ប្រចាំឆ្នាំ<br><span style="font-size:10pt;">YEARLY SUMMARY REPORT</span></div>
                <div class="muted right">ឆ្នាំ / Year: <strong>{{ $year }}</strong></div>
                <div class="muted right">អគារ / Building: <strong>{{ $building ? $building->code . ' - ' . $building->name : 'ទាំងអស់ (All)' }}</strong></div>
            </td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td class="kpi-box">
                <div class="kpi-label">សរុបចេញវិក្កយបត្រ ({{ $summary['invoice_count'] }})</div>
                <div class="kpi-val">${{ number_format($summary['total_billed'], 2) }}</div>
            </td>
            <td class="kpi-box green">
                <div class="kpi-label">ប្រមូលបានសរុប (Collected)</div>
                <div class="kpi-val">${{ number_format($summary['total_paid'], 2) }}</div>
            </td>
            <td class="kpi-box rose">
                <div class="kpi-label">នៅខ្វះសរុប (Outstanding)</div>
                <div class="kpi-val">${{ number_format($summary['total_balance'], 2) }}</div>
            </td>
            <td class="kpi-box sky">
                <div class="kpi-label">អត្រាប្រមូលប្រាក់ប្រចាំឆ្នាំ</div>
                <div class="kpi-val">{{ $summary['collection_rate'] }}%</div>
            </td>
        </tr>
    </table>

    <h3>១. តារាងសង្ខេបប្រចាំខែទាំង ១២ — ឆ្នាំ {{ $year }}</h3>
    <table class="data">
        <thead>
            <tr>
                <th>ខែ (Month)</th>
                <th class="center">វិក្កយបត្រ</th>
                <th class="right">ថ្លៃបន្ទប់</th>
                <th class="right">ភ្លើង+ទឹក</th>
                <th class="right">សេវា</th>
                <th class="right">សរុប</th>
                <th class="right">ប្រមូលបាន</th>
                <th class="right">នៅខ្វះ</th>
                <th class="center">Rate</th>
                <th class="center">In/Out</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($months as $m)
                <tr>
                    <td>{{ $m['label'] }}</td>
                    <td class="center">{{ $m['invoice_count'] }}</td>
                    <td class="right">${{ number_format($m['room_rent'], 2) }}</td>
                    <td class="right">${{ number_format($m['electricity_cost'] + $m['water_cost'], 2) }}</td>
                    <td class="right">${{ number_format($m['extra_services'], 2) }}</td>
                    <td class="right"><strong>${{ number_format($m['total_billed'], 2) }}</strong></td>
                    <td class="right">${{ number_format($m['total_paid'], 2) }}</td>
                    <td class="right">${{ number_format($m['total_balance'], 2) }}</td>
                    <td class="center">{{ $m['collection_rate'] }}%</td>
                    <td class="center">+{{ $m['check_ins'] }}/-{{ $m['check_outs'] }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td>សរុប {{ $year }}</td>
                <td class="center">{{ $summary['invoice_count'] }}</td>
                <td class="right">${{ number_format($summary['room_rent'], 2) }}</td>
                <td class="right">${{ number_format($summary['electricity_cost'] + $summary['water_cost'], 2) }}</td>
                <td class="right">${{ number_format($summary['extra_services'], 2) }}</td>
                <td class="right">${{ number_format($summary['total_billed'], 2) }}</td>
                <td class="right">${{ number_format($summary['total_paid'], 2) }}</td>
                <td class="right">${{ number_format($summary['total_balance'], 2) }}</td>
                <td class="center">{{ $summary['collection_rate'] }}%</td>
                <td class="center">+{{ $summary['check_ins'] }}/-{{ $summary['check_outs'] }}</td>
            </tr>
        </tbody>
    </table>

    <h3>២. សង្ខេបប្រើប្រាស់ទឹកភ្លើង &amp; ថែទាំប្រចាំឆ្នាំ</h3>
    <table class="data">
        <tbody>
            <tr>
                <td><strong>អគ្គិសនីប្រើសរុប:</strong> {{ number_format($summary['electricity_usage'], 1) }} kWh</td>
                <td><strong>ទឹកស្អាតប្រើសរុប:</strong> {{ number_format($summary['water_usage'], 1) }} m³</td>
                <td><strong>សំណើជួសជុល:</strong> {{ $summary['tickets_total'] }} (ដោះស្រាយរួច: {{ $summary['tickets_resolved'] }})</td>
                <td><strong>បន្ទប់:</strong> {{ $roomStats['occupied_rooms'] }}/{{ $roomStats['total_rooms'] }} ជួល</td>
            </tr>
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

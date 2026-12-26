<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_no }}</title>
    <style>
        body {
            font-family: notosanskhmer, DejaVu Sans, sans-serif;
            font-size: 11.5px;
            color: #1e293b;
            margin: 0;
            padding: 18px;
            line-height: 1.5;
        }
        .header { width: 100%; border-bottom: 2px solid #4f46e5; padding-bottom: 10px; margin-bottom: 16px; }
        .header td { vertical-align: top; border: none; padding: 0; }
        h1 { margin: 0; font-size: 18px; color: #312e81; }
        .muted { color: #64748b; font-size: 10.5px; }
        .meta { width: 100%; margin-bottom: 14px; }
        .meta td { width: 50%; vertical-align: top; border: none; padding: 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th { background: #f1f5f9; color: #334155; text-align: left; padding: 8px; border: 1px solid #cbd5e1; font-size: 11px; }
        table.items td { padding: 8px; border: 1px solid #cbd5e1; }
        .right { text-align: right; }
        .total-row td { font-weight: bold; font-size: 13px; background: #eef2ff; }
        .khqr-box { margin-top: 22px; padding: 14px; border: 1px dashed #94a3b8; text-align: center; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1>{{ config('rental.company.name_km') }}</h1>
                <div>{{ config('rental.company.name') }}</div>
                <div class="muted">{{ config('rental.company.address') }} | Tel: {{ config('rental.company.phone') }}</div>
            </td>
            <td class="right">
                <strong style="font-size: 15px; color: #312e81;">វិក្កយបត្រ / INVOICE</strong><br>
                <strong>{{ $invoice->invoice_no }}</strong><br>
                <span class="muted">ខែ / Billing Month: {{ $invoice->billing_month }}</span>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>
                <strong>អ្នកជួល (Tenant):</strong> {{ $invoice->tenant->full_name }}<br>
                <strong>ទូរស័ព្ទ (Phone):</strong> {{ $invoice->tenant->phone }}<br>
                <strong>បន្ទប់ (Room):</strong> {{ $invoice->room->full_label }} ({{ $invoice->room->building->name }})
            </td>
            <td class="right">
                <strong>កុងត្រា (Contract):</strong> {{ $invoice->contract->contract_no }}<br>
                <strong>ថ្ងៃផុតកំណត់ (Due Date):</strong> {{ optional($invoice->due_date)->format('d M Y') }}<br>
                <strong>ស្ថានភាព (Status):</strong> {{ strtoupper($invoice->status) }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>បរិយាយ / Description</th>
                <th>ព័ត៌មានលម្អិត / Details</th>
                <th class="right">ទឹកប្រាក់ / Amount (USD)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>ថ្លៃឈ្នួលបន្ទប់ (Room Rent)</td>
                <td>ប្រចាំខែ {{ $invoice->billing_month }}</td>
                <td class="right">${{ number_format($invoice->room_rent, 2) }}</td>
            </tr>
            <tr>
                <td>ថ្លៃអគ្គិសនី (Electricity)</td>
                <td>
                    @if ($invoice->meterReading)
                        {{ $invoice->meterReading->prev_electricity }} → {{ $invoice->meterReading->curr_electricity }} ({{ $invoice->meterReading->electricity_usage }} kWh)
                    @else
                        —
                    @endif
                </td>
                <td class="right">${{ number_format($invoice->electricity_cost, 2) }}</td>
            </tr>
            <tr>
                <td>ថ្លៃទឹក (Water)</td>
                <td>
                    @if ($invoice->meterReading)
                        {{ $invoice->meterReading->prev_water }} → {{ $invoice->meterReading->curr_water }} ({{ $invoice->meterReading->water_usage }} m³)
                    @else
                        —
                    @endif
                </td>
                <td class="right">${{ number_format($invoice->water_cost, 2) }}</td>
            </tr>
            <tr>
                <td>សេវាបន្ថែម (Extra Services)</td>
                <td>សំរាម / Wi-Fi / ចំណត</td>
                <td class="right">${{ number_format($invoice->extra_services, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="2">សរុបត្រូវបង់ / TOTAL AMOUNT DUE</td>
                <td class="right">${{ number_format($invoice->total_amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="khqr-box">
        <strong>{{ config('rental.khqr.bank_name') }} — {{ config('rental.khqr.account_name') }}</strong><br>
        @php $khqrFile = public_path(config('rental.khqr.image_path')); @endphp
        @if (file_exists($khqrFile))
            <img src="{{ $khqrFile }}" alt="KHQR" style="width: 145px; margin-top: 8px;">
        @else
            <p class="muted">Please place your KHQR image at public/{{ config('rental.khqr.image_path') }}</p>
        @endif
        <p class="muted" style="margin-bottom: 0;">
            បន្ទាប់ពីផ្ទេរប្រាក់រួច សូមផ្ញើរូបភាពបង្កាន់ដៃ (Slip) មកកាន់ Telegram Bot របស់យើង។
        </p>
    </div>
</body>
</html>

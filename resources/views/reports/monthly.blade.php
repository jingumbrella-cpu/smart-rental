@extends('layouts.app')

@section('title', 'របាយការណ៍ប្រចាំខែ (Monthly Report)')
@section('header', 'របាយការណ៍ប្រចាំខែ (Monthly Financial & Operational Report)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5 print:hidden">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="month" name="month" value="{{ $billingMonth }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
            <select name="building_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                <option value="">អគារទាំងអស់</option>
                @foreach ($buildings as $b)
                    <option value="{{ $b->id }}" @selected($buildingId === $b->id)>{{ $b->code }} — {{ $b->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm">បង្ហាញ</button>
        </form>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.monthly.pdf', ['month' => $billingMonth, 'building_id' => $buildingId]) }}"
               class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium shadow-sm">
                📄 Export PDF
            </a>
            <a href="{{ route('reports.monthly.csv', ['month' => $billingMonth, 'building_id' => $buildingId]) }}"
               class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium shadow-sm">
                📥 Excel (CSV)
            </a>
            <a href="{{ route('reports.daily') }}" class="px-3.5 py-2 rounded-lg border border-indigo-200 text-indigo-600 hover:bg-indigo-50 text-sm font-medium">
                ← ថ្ងៃ
            </a>
            <a href="{{ route('reports.yearly') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">
                របាយការណ៍ឆ្នាំ →
            </a>
        </div>
    </div>

    <!-- Financial KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">សរុបចេញវិក្កយបត្រ ({{ $summary['invoice_count'] }})</div>
            <div class="text-2xl font-bold text-indigo-600 mt-1">${{ number_format($summary['total_billed'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">ប្រមូលបានរួច (Collected)</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">${{ number_format($summary['total_paid'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">នៅខ្វះ (Outstanding)</div>
            <div class="text-2xl font-bold text-rose-600 mt-1">${{ number_format($summary['total_balance'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">អត្រាប្រមូលប្រាក់ (Collection Rate)</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ $summary['collection_rate'] }}%</div>
            <div class="mt-2 h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ min(100, $summary['collection_rate']) }}%"></div>
            </div>
        </div>
    </div>

    <!-- Breakdown cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-sm space-y-2">
            <h3 class="font-semibold text-slate-800 mb-2">បែងចែកចំណូល ({{ $billingMonth }})</h3>
            <div class="flex justify-between"><span class="text-slate-500">ថ្លៃបន្ទប់:</span><strong>${{ number_format($summary['room_rent'], 2) }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ថ្លៃភ្លើង:</span><strong>${{ number_format($summary['electricity_cost'], 2) }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ថ្លៃទឹក:</span><strong>${{ number_format($summary['water_cost'], 2) }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">សេវាបន្ថែម:</span><strong>${{ number_format($summary['extra_services'], 2) }}</strong></div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-sm space-y-2">
            <h3 class="font-semibold text-slate-800 mb-2">ប្រើប្រាស់ទឹកភ្លើង & ចលនាអ្នកជួល</h3>
            <div class="flex justify-between"><span class="text-slate-500">ភ្លើងសរុប:</span><strong>{{ number_format($summary['electricity_usage'], 1) }} kWh</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ទឹកសរុប:</span><strong>{{ number_format($summary['water_usage'], 1) }} m³</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ចូលជួលថ្មី (Check-in):</span><strong class="text-emerald-600">+{{ $summary['check_ins'] }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ចាកចេញ (Check-out):</span><strong class="text-rose-600">-{{ $summary['check_outs'] }}</strong></div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-sm space-y-2">
            <h3 class="font-semibold text-slate-800 mb-2">ស្ថិតិជួសជុលប្រចាំខែ</h3>
            <div class="flex justify-between"><span class="text-slate-500">Open:</span><strong class="text-amber-600">{{ $summary['tickets_open'] }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">In Progress:</span><strong class="text-sky-600">{{ $summary['tickets_in_progress'] }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">Resolved:</span><strong class="text-emerald-600">{{ $summary['tickets_resolved'] }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">កុងត្រាជិតផុត (30 ថ្ងៃ):</span><strong class="text-rose-600">{{ $expiringSoon->count() }}</strong></div>
        </div>
    </div>

    <!-- Unpaid / Overdue Invoices -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-sm text-rose-700">
            បញ្ជីវិក្កយបត្រមិនទាន់បង់ / នៅខ្វះ ({{ $unpaidInvoices->count() }})
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-2.5">វិក្កយបត្រ</th>
                        <th class="px-5 py-2.5">បន្ទប់ / អ្នកជួល</th>
                        <th class="px-5 py-2.5 text-right">សរុប</th>
                        <th class="px-5 py-2.5 text-right">បានបង់</th>
                        <th class="px-5 py-2.5 text-right">នៅខ្វះ</th>
                        <th class="px-5 py-2.5">ស្ថានភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($unpaidInvoices as $inv)
                        <tr>
                            <td class="px-5 py-2.5 font-medium">
                                <a href="{{ route('invoices.show', $inv) }}" class="text-indigo-600 hover:underline">{{ $inv->invoice_no }}</a>
                            </td>
                            <td class="px-5 py-2.5">{{ $inv->room->full_label }} — {{ $inv->tenant->full_name }}</td>
                            <td class="px-5 py-2.5 text-right">${{ number_format($inv->total_amount, 2) }}</td>
                            <td class="px-5 py-2.5 text-right text-emerald-600">${{ number_format($inv->paid_amount, 2) }}</td>
                            <td class="px-5 py-2.5 text-right font-semibold text-rose-600">${{ number_format($inv->balance_due, 2) }}</td>
                            <td class="px-5 py-2.5 text-xs uppercase">{{ $inv->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-6 text-center text-emerald-600">អស្ចារ្យ! វិក្កយបត្រខែ {{ $billingMonth }} ត្រូវបានបង់គ្រប់ចំនួនអស់ហើយ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

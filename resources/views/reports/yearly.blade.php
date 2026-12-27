@extends('layouts.app')

@section('title', 'របាយការណ៍ប្រចាំឆ្នាំ (Yearly Report)')
@section('header', 'របាយការណ៍ប្រចាំឆ្នាំ (Yearly Financial & Operational Report)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5 print:hidden">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <select name="year" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium">
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected($year === $y)>ឆ្នាំ {{ $y }}</option>
                @endforeach
            </select>
            <select name="building_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                <option value="">អគារទាំងអស់</option>
                @foreach ($buildings as $b)
                    <option value="{{ $b->id }}" @selected($buildingId === $b->id)>{{ $b->code }} — {{ $b->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm">បង្ហាញ</button>
        </form>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.yearly.pdf', ['year' => $year, 'building_id' => $buildingId]) }}"
               class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium shadow-sm">
                📄 Export PDF
            </a>
            <a href="{{ route('reports.yearly.csv', ['year' => $year, 'building_id' => $buildingId]) }}"
               class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium shadow-sm">
                📥 Export Excel (CSV)
            </a>
            <a href="{{ route('reports.monthly') }}" class="px-3.5 py-2 rounded-lg border border-indigo-200 text-indigo-600 hover:bg-indigo-50 text-sm font-medium">
                ← របាយការណ៍ខែ
            </a>
        </div>
    </div>

    <!-- Annual KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">សរុបចេញវិក្កយបត្រឆ្នាំ {{ $year }} ({{ $summary['invoice_count'] }})</div>
            <div class="text-2xl font-bold text-indigo-600 mt-1">${{ number_format($summary['total_billed'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">ប្រមូលបានសរុប (Collected)</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">${{ number_format($summary['total_paid'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">នៅខ្វះសរុប (Outstanding)</div>
            <div class="text-2xl font-bold text-rose-600 mt-1">${{ number_format($summary['total_balance'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">អត្រាប្រមូលប្រាក់ប្រចាំឆ្នាំ</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ $summary['collection_rate'] }}%</div>
            <div class="mt-2 h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ min(100, $summary['collection_rate']) }}%"></div>
            </div>
        </div>
    </div>

    <!-- Breakdown cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-sm space-y-2">
            <h3 class="font-semibold text-slate-800 mb-2">បែងចែកចំណូលឆ្នាំ {{ $year }}</h3>
            <div class="flex justify-between"><span class="text-slate-500">ថ្លៃបន្ទប់:</span><strong>${{ number_format($summary['room_rent'], 2) }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ថ្លៃភ្លើង:</span><strong>${{ number_format($summary['electricity_cost'], 2) }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ថ្លៃទឹក:</span><strong>${{ number_format($summary['water_cost'], 2) }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">សេវាបន្ថែម:</span><strong>${{ number_format($summary['extra_services'], 2) }}</strong></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-sm space-y-2">
            <h3 class="font-semibold text-slate-800 mb-2">ប្រើប្រាស់ទឹកភ្លើងសរុប</h3>
            <div class="flex justify-between"><span class="text-slate-500">អគ្គិសនី:</span><strong>{{ number_format($summary['electricity_usage'], 1) }} kWh</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ទឹកស្អាត:</span><strong>{{ number_format($summary['water_usage'], 1) }} m³</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">បន្ទប់សរុប / មានអ្នកជួល:</span><strong>{{ $roomStats['occupied_rooms'] }} / {{ $roomStats['total_rooms'] }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">បន្ទប់ទំនេរ:</span><strong class="text-sky-600">{{ $roomStats['available_rooms'] }}</strong></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-sm space-y-2">
            <h3 class="font-semibold text-slate-800 mb-2">ចលនាអ្នកជួល & ជួសជុល</h3>
            <div class="flex justify-between"><span class="text-slate-500">ចូលជួលថ្មី (Check-in):</span><strong class="text-emerald-600">+{{ $summary['check_ins'] }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ចាកចេញ (Check-out):</span><strong class="text-rose-600">-{{ $summary['check_outs'] }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">សំណើជួសជុលសរុប:</span><strong>{{ $summary['tickets_total'] }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">ដោះស្រាយរួច:</span><strong class="text-emerald-600">{{ $summary['tickets_resolved'] }}</strong></div>
        </div>
    </div>

    <!-- 12-Month Breakdown Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-sm text-slate-800">
            តារាងសង្ខេបប្រចាំខែទាំង ១២ — ឆ្នាំ {{ $year }}
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5">ខែ</th>
                        <th class="px-4 py-2.5 text-center">វិក្កយបត្រ</th>
                        <th class="px-4 py-2.5 text-right">ថ្លៃបន្ទប់</th>
                        <th class="px-4 py-2.5 text-right">ទឹក+ភ្លើង</th>
                        <th class="px-4 py-2.5 text-right">សរុប</th>
                        <th class="px-4 py-2.5 text-right">ប្រមូលបាន</th>
                        <th class="px-4 py-2.5 text-right">នៅខ្វះ</th>
                        <th class="px-4 py-2.5 text-center">Rate</th>
                        <th class="px-4 py-2.5 text-center">In / Out</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($months as $m)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-medium">
                                <a href="{{ route('reports.monthly', ['month' => $m['month'], 'building_id' => $buildingId]) }}" class="text-indigo-600 hover:underline">{{ $m['label'] }}</a>
                            </td>
                            <td class="px-4 py-2.5 text-center">{{ $m['invoice_count'] }}</td>
                            <td class="px-4 py-2.5 text-right">${{ number_format($m['room_rent'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right">${{ number_format($m['electricity_cost'] + $m['water_cost'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">${{ number_format($m['total_billed'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right text-emerald-600">${{ number_format($m['total_paid'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right text-rose-600">${{ number_format($m['total_balance'], 2) }}</td>
                            <td class="px-4 py-2.5 text-center text-xs font-medium">{{ $m['collection_rate'] }}%</td>
                            <td class="px-4 py-2.5 text-center text-xs">
                                <span class="text-emerald-600">+{{ $m['check_ins'] }}</span> / <span class="text-rose-600">-{{ $m['check_outs'] }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-indigo-50 font-bold text-slate-800 border-t-2 border-indigo-200">
                    <tr>
                        <td class="px-4 py-3">សរុបឆ្នាំ {{ $year }}</td>
                        <td class="px-4 py-3 text-center">{{ $summary['invoice_count'] }}</td>
                        <td class="px-4 py-3 text-right">${{ number_format($summary['room_rent'], 2) }}</td>
                        <td class="px-4 py-3 text-right">${{ number_format($summary['electricity_cost'] + $summary['water_cost'], 2) }}</td>
                        <td class="px-4 py-3 text-right">${{ number_format($summary['total_billed'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-emerald-700">${{ number_format($summary['total_paid'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-rose-700">${{ number_format($summary['total_balance'], 2) }}</td>
                        <td class="px-4 py-3 text-center">{{ $summary['collection_rate'] }}%</td>
                        <td class="px-4 py-3 text-center">+{{ $summary['check_ins'] }} / -{{ $summary['check_outs'] }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection

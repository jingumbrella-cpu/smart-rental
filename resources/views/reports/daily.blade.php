@extends('layouts.app')

@section('title', 'របាយការណ៍ប្រចាំថ្ងៃ (Daily Report)')
@section('header', 'របាយការណ៍ប្រចាំថ្ងៃ (Daily Operational Report)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5 print:hidden">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="date" name="date" value="{{ $date }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
            <select name="building_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                <option value="">អគារទាំងអស់</option>
                @foreach ($buildings as $b)
                    <option value="{{ $b->id }}" @selected($buildingId === $b->id)>{{ $b->code }} — {{ $b->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm">បង្ហាញ</button>
        </form>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.daily.pdf', ['date' => $date, 'building_id' => $buildingId]) }}"
               class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium shadow-sm">
                📄 Export PDF
            </a>
            <a href="{{ route('reports.daily.csv', ['date' => $date, 'building_id' => $buildingId]) }}"
               class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium shadow-sm">
                📥 Excel (CSV)
            </a>
            <form action="{{ route('reports.daily.telegram') }}" method="POST">
                @csrf
                <input type="hidden" name="date" value="{{ $date }}">
                <input type="hidden" name="building_id" value="{{ $buildingId }}">
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium shadow-sm">
                    ✈️ Telegram
                </button>
            </form>
            <a href="{{ route('reports.monthly') }}" class="px-3.5 py-2 rounded-lg border border-indigo-200 text-indigo-600 hover:bg-indigo-50 text-sm font-medium">
                របាយការណ៍ខែ
            </a>
            <a href="{{ route('reports.yearly') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">
                ឆ្នាំ →
            </a>
        </div>
    </div>

    <!-- Room & Daily KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">បន្ទប់សរុប / មានអ្នកជួល</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ $summary['occupied_rooms'] }} / {{ $summary['total_rooms'] }}</div>
            <div class="text-xs text-slate-500 mt-1">ទំនេរ: <strong class="text-sky-600">{{ $summary['available_rooms'] }}</strong> • ជួសជុល: <strong class="text-amber-600">{{ $summary['maintenance_rooms'] }}</strong></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">ចូលជួលថ្មី / ចាកចេញ ({{ $date }})</div>
            <div class="text-2xl font-bold mt-1">
                <span class="text-emerald-600">+{{ $checkIns->count() }}</span>
                <span class="text-slate-300 mx-1">/</span>
                <span class="text-rose-600">-{{ $checkOuts->count() }}</span>
            </div>
            <div class="text-xs text-slate-500 mt-1">Check-in / Check-out</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">ចំណូលអនុម័តថ្ងៃនេះ</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">${{ number_format($summary['payments_approved_total'], 2) }}</div>
            <div class="text-xs text-amber-600 mt-1">Slip រង់ចាំអនុម័ត: {{ $summary['pending_slips_count'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">សំណើជួសជុលថ្មីថ្ងៃនេះ</div>
            <div class="text-2xl font-bold text-sky-600 mt-1">{{ $ticketsToday->count() }}</div>
            <div class="text-xs text-slate-500 mt-1">កំពុងបើកសរុប: {{ $summary['open_tickets_total'] }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Check-ins -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-sm text-emerald-700">🟢 អ្នកមកជួលថ្មី (Check-in)</div>
            <div class="divide-y divide-slate-100 text-sm">
                @forelse ($checkIns as $c)
                    <div class="px-5 py-3 flex items-center justify-between">
                        <div>
                            <div class="font-medium">{{ $c->room->full_label }} — {{ $c->tenant->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $c->contract_no }} • {{ $c->tenant->phone }}</div>
                        </div>
                        <span class="font-semibold text-slate-700">${{ number_format($c->monthly_rent, 2) }}</span>
                    </div>
                @empty
                    <div class="px-5 py-6 text-center text-slate-400">គ្មានអ្នកជួលថ្មីនៅថ្ងៃ {{ $date }} ទេ។</div>
                @endforelse
            </div>
        </div>

        <!-- Check-outs -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-sm text-rose-700">🔴 អ្នកចាកចេញ (Check-out / Terminated)</div>
            <div class="divide-y divide-slate-100 text-sm">
                @forelse ($checkOuts as $c)
                    <div class="px-5 py-3 flex items-center justify-between">
                        <div>
                            <div class="font-medium">{{ $c->room->full_label }} — {{ $c->tenant->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $c->contract_no }} • ស្ថានភាព: {{ $c->status }}</div>
                        </div>
                        <span class="text-xs text-slate-500">ផុត {{ $c->end_date->format('d M Y') }}</span>
                    </div>
                @empty
                    <div class="px-5 py-6 text-center text-slate-400">គ្មានអ្នកចាកចេញនៅថ្ងៃ {{ $date }} ទេ។</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Payments Today -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-sm text-slate-800">💵 ការបង់ប្រាក់ថ្ងៃ {{ $date }}</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-2.5">វិក្កយបត្រ</th>
                        <th class="px-5 py-2.5">បន្ទប់ / អ្នកជួល</th>
                        <th class="px-5 py-2.5">វិធី</th>
                        <th class="px-5 py-2.5 text-right">ទឹកប្រាក់</th>
                        <th class="px-5 py-2.5">ស្ថានភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($paymentsToday as $p)
                        <tr>
                            <td class="px-5 py-2.5 font-medium">{{ $p->invoice->invoice_no }}</td>
                            <td class="px-5 py-2.5">{{ $p->invoice->room->full_label }} — {{ $p->tenant?->full_name ?? '—' }}</td>
                            <td class="px-5 py-2.5 uppercase text-xs">{{ $p->payment_method }}</td>
                            <td class="px-5 py-2.5 text-right font-semibold">${{ number_format($p->amount, 2) }}</td>
                            <td class="px-5 py-2.5 text-xs">{{ $p->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-6 text-center text-slate-400">គ្មានការបង់ប្រាក់នៅថ្ងៃ {{ $date }} ទេ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

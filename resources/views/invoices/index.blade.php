@extends('layouts.app')

@section('title', 'វិក្កយបត្រ (Invoices)')
@section('header', 'គ្រប់គ្រងវិក្កយបត្រប្រចាំខែ (Automated Billing)')

@section('content')
    <!-- Summary KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">ចំនួនវិក្កយបត្រ</div>
            <div class="text-xl font-bold text-slate-800 mt-1">{{ $summary['count'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">សរុបត្រូវប្រមូល</div>
            <div class="text-xl font-bold text-indigo-600 mt-1">${{ number_format($summary['total_amount'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">ប្រមូលបានរួច</div>
            <div class="text-xl font-bold text-emerald-600 mt-1">${{ number_format($summary['paid_amount'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">ល្បឿន Queue មធ្យម</div>
            <div class="text-xl font-bold text-slate-700 mt-1">{{ $summary['avg_queue_ms'] ? $summary['avg_queue_ms'] . ' ms' : '—' }}</div>
        </div>
    </div>

    <!-- Filters & Bulk Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="month" name="month" value="{{ $billingMonth }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
            <select name="status" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                <option value="">ស្ថានភាពទាំងអស់</option>
                <option value="unpaid" @selected(request('status') === 'unpaid')>Unpaid</option>
                <option value="partial" @selected(request('status') === 'partial')>Partial</option>
                <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                <option value="overdue" @selected(request('status') === 'overdue')>Overdue</option>
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm">ច្រោះ</button>
        </form>

        <div class="flex flex-wrap gap-2">
            <form action="{{ route('invoices.generate') }}" method="POST">
                @csrf
                <input type="hidden" name="billing_month" value="{{ $billingMonth }}">
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium shadow-sm">
                    ⚡ បង្កើតវិក្កយបត្រខែនេះ
                </button>
            </form>
            <form action="{{ route('invoices.dispatch-queue') }}" method="POST">
                @csrf
                <input type="hidden" name="billing_month" value="{{ $billingMonth }}">
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium shadow-sm">
                    🚀 ផ្ញើ PDF ទាំងអស់តាម Queue
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">លេខ</th>
                        <th class="px-4 py-3">បន្ទប់ / អ្នកជួល</th>
                        <th class="px-4 py-3 text-right">ថ្លៃបន្ទប់</th>
                        <th class="px-4 py-3 text-right">ភ្លើង</th>
                        <th class="px-4 py-3 text-right">ទឹក</th>
                        <th class="px-4 py-3 text-right">សរុប</th>
                        <th class="px-4 py-3">ស្ថានភាព</th>
                        <th class="px-4 py-3">Queue/PDF</th>
                        <th class="px-4 py-3 text-right">សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $inv)
                        @php
                            $badge = match($inv->status) {
                                'paid' => 'bg-emerald-50 text-emerald-700',
                                'partial' => 'bg-sky-50 text-sky-700',
                                'overdue' => 'bg-rose-50 text-rose-700',
                                default => 'bg-amber-50 text-amber-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ route('invoices.show', $inv) }}" class="text-indigo-600 hover:underline">{{ $inv->invoice_no }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $inv->room->full_label }}</div>
                                <div class="text-xs text-slate-500">{{ $inv->tenant->full_name }}</div>
                            </td>
                            <td class="px-4 py-3 text-right">${{ number_format($inv->room_rent, 2) }}</td>
                            <td class="px-4 py-3 text-right">${{ number_format($inv->electricity_cost, 2) }}</td>
                            <td class="px-4 py-3 text-right">${{ number_format($inv->water_cost, 2) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">${{ number_format($inv->total_amount, 2) }}</td>
                            <td class="px-4 py-3"><span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $badge }}">{{ $inv->status }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-500">
                                @if ($inv->queue_dispatch_ms !== null)
                                    {{ $inv->queue_dispatch_ms }} ms
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('invoices.pdf', $inv) }}" class="text-xs px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50">PDF</a>
                                <a href="{{ route('invoices.show', $inv) }}" class="text-xs px-2.5 py-1 rounded border border-indigo-200 text-indigo-600 hover:bg-indigo-50">មើល</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-8 text-center text-slate-400">មិនទាន់មានវិក្កយបត្រសម្រាប់ខែ {{ $billingMonth }} ទេ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $invoices->links() }}</div>
@endsection

@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'ផ្ទាំងគ្រប់គ្រងសរុប (Dashboard)')

@section('content')
    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500">អគារ & បន្ទប់សរុប</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-slate-800">{{ $stats['total_rooms'] }}</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700">{{ $stats['buildings'] }} អគារ</span>
            </div>
            <div class="mt-2 text-xs text-slate-500">
                មានអ្នកជួល: <strong class="text-emerald-600">{{ $stats['occupied_rooms'] }}</strong> •
                ទំនេរ: <strong class="text-slate-700">{{ $stats['available_rooms'] }}</strong> •
                ជួសជុល: <strong class="text-amber-600">{{ $stats['maintenance_rooms'] }}</strong>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500">អត្រាជួលបន្ទប់ (Occupancy)</div>
            <div class="mt-2 text-2xl font-bold text-indigo-600">{{ $stats['occupancy_rate'] }}%</div>
            <div class="mt-3 h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-indigo-600 rounded-full" style="width: {{ min(100, $stats['occupancy_rate']) }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500">ចំណូលខែនេះ ({{ now()->format('Y-m') }})</div>
            <div class="mt-2 text-2xl font-bold text-emerald-600">${{ number_format($stats['monthly_revenue'], 2) }}</div>
            <div class="mt-2 text-xs text-slate-500">
                រំពឹងទុកសរុប: ${{ number_format($stats['monthly_expected'], 2) }}
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500">ការងារត្រូវពិនិត្យ</div>
            <div class="mt-2 grid grid-cols-3 gap-2 text-center">
                <div class="bg-amber-50 rounded-lg py-2">
                    <div class="text-lg font-bold text-amber-700">{{ $stats['pending_payments'] }}</div>
                    <div class="text-[10px] text-amber-600">Slip</div>
                </div>
                <div class="bg-rose-50 rounded-lg py-2">
                    <div class="text-lg font-bold text-rose-700">{{ $stats['unpaid_invoices'] }}</div>
                    <div class="text-[10px] text-rose-600">មិនទាន់បង់</div>
                </div>
                <div class="bg-sky-50 rounded-lg py-2">
                    <div class="text-lg font-bold text-sky-700">{{ $stats['open_tickets'] }}</div>
                    <div class="text-[10px] text-sky-600">ជួសជុល</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick links -->
    <div class="flex flex-wrap gap-2 mb-6">
        <a href="{{ route('buildings.create') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-200 hover:border-indigo-400 text-sm font-medium text-slate-700 shadow-sm transition">+ បន្ថែមអគារ</a>
        <a href="{{ route('rooms.create') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-200 hover:border-indigo-400 text-sm font-medium text-slate-700 shadow-sm transition">+ បន្ថែមបន្ទប់</a>
        <a href="{{ route('tenants.create') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-200 hover:border-indigo-400 text-sm font-medium text-slate-700 shadow-sm transition">+ បន្ថែមអ្នកជួល</a>
        <a href="{{ route('contracts.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-sm font-medium text-white shadow-sm transition">+ បង្កើតកុងត្រាជួល</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Expiring Contracts -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-semibold text-sm text-slate-800">កុងត្រាជិតផុតកំណត់ (30 ថ្ងៃ)</h2>
                <a href="{{ route('contracts.index', ['status' => 'expiring']) }}" class="text-xs text-indigo-600 hover:underline">មើលទាំងអស់</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($expiringContracts as $contract)
                    <a href="{{ route('contracts.show', $contract) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50 transition">
                        <div>
                            <div class="text-sm font-medium text-slate-800">{{ $contract->room->full_label }} — {{ $contract->tenant->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $contract->contract_no }}</div>
                        </div>
                        <span class="text-xs px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 font-medium">
                            ផុត {{ $contract->end_date->format('d M Y') }}
                        </span>
                    </a>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-400">គ្មានកុងត្រាជិតផុតកំណត់ទេ។</div>
                @endforelse
            </div>
        </div>

        <!-- Maintenance Tickets -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-semibold text-sm text-slate-800">សំណើជួសជុលកំពុងដំណើរការ</h2>
                <span class="text-xs text-slate-400">Telegram Linked: {{ $stats['linked_tenants'] }}/{{ $stats['tenants'] }}</span>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($pendingTickets as $ticket)
                    <div class="flex items-center justify-between px-5 py-3">
                        <div>
                            <div class="text-sm font-medium text-slate-800">{{ $ticket->title }}</div>
                            <div class="text-xs text-slate-500">{{ $ticket->room->full_label }} • {{ $ticket->ticket_no }}</div>
                        </div>
                        <span class="text-xs px-2.5 py-1 rounded-full {{ $ticket->status === 'in_progress' ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ $ticket->status }}
                        </span>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-400">គ្មានសំណើជួសជុលទេ។</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Invoices -->
    <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-semibold text-sm text-slate-800">វិក្កយបត្រថ្មីៗ (Recent Invoices)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">លេខវិក្កយបត្រ</th>
                        <th class="px-5 py-3">បន្ទប់</th>
                        <th class="px-5 py-3">អ្នកជួល</th>
                        <th class="px-5 py-3">ខែ</th>
                        <th class="px-5 py-3 text-right">សរុប</th>
                        <th class="px-5 py-3">ស្ថានភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentInvoices as $inv)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $inv->invoice_no }}</td>
                            <td class="px-5 py-3">{{ $inv->room->full_label }}</td>
                            <td class="px-5 py-3">{{ $inv->tenant->full_name }}</td>
                            <td class="px-5 py-3">{{ $inv->billing_month }}</td>
                            <td class="px-5 py-3 text-right font-semibold">${{ number_format($inv->total_amount, 2) }}</td>
                            <td class="px-5 py-3">
                                @php
                                    $badge = match($inv->status) {
                                        'paid' => 'bg-emerald-50 text-emerald-700',
                                        'partial' => 'bg-sky-50 text-sky-700',
                                        'overdue' => 'bg-rose-50 text-rose-700',
                                        default => 'bg-amber-50 text-amber-700',
                                    };
                                @endphp
                                <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $badge }}">{{ $inv->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">មិនទាន់មានវិក្កយបត្រទេ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

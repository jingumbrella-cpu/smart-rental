@extends('layouts.portal')

@section('title', 'ទំព័រដើម')
@section('header', 'ទំព័រដើម (Home)')

@section('content')
    <!-- Balance Summary Card -->
    <div class="rounded-2xl bg-gradient-to-br from-indigo-600 to-indigo-800 text-white p-5 shadow-md">
        <div class="text-xs text-indigo-100">សួស្តី, {{ $tenant->full_name }} 👋</div>
        <div class="mt-1 flex flex-wrap gap-1.5">
            @forelse ($tenant->activeContracts as $ac)
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-white/20 font-medium">បន្ទប់ {{ $ac->room?->full_label }}</span>
            @empty
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-white/20">គ្មានបន្ទប់សកម្ម</span>
            @endforelse
        </div>

        <div class="mt-4 pt-3 border-t border-white/15 flex items-end justify-between">
            <div>
                <div class="text-[11px] text-indigo-200">ទឹកប្រាក់ត្រូវបង់សរុប ({{ $unpaidInvoices->count() }} វិក្កយបត្រ)</div>
                <div class="text-3xl font-bold mt-0.5">${{ number_format($totalDue, 2) }}</div>
            </div>
            @if ($unpaidInvoices->isNotEmpty())
                <a href="{{ route('portal.invoices.show', $unpaidInvoices->first()) }}"
                   class="px-3.5 py-2 rounded-xl bg-white text-indigo-700 text-xs font-semibold shadow">
                    បង់ប្រាក់ឥឡូវ
                </a>
            @endif
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-3 gap-2.5 text-center">
        <a href="{{ route('portal.invoices', ['status' => 'unpaid']) }}" class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm hover:border-indigo-300">
            <div class="text-lg font-bold text-rose-600">{{ $unpaidInvoices->count() }}</div>
            <div class="text-[11px] text-slate-600 mt-0.5">មិនទាន់បង់</div>
        </a>
        <a href="{{ route('portal.invoices') }}" class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm hover:border-indigo-300">
            <div class="text-lg font-bold text-amber-600">{{ $pendingSlips }}</div>
            <div class="text-[11px] text-slate-600 mt-0.5">Slip រង់ចាំ</div>
        </a>
        <a href="{{ route('portal.tickets') }}" class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm hover:border-indigo-300">
            <div class="text-lg font-bold text-sky-600">{{ $openTickets }}</div>
            <div class="text-[11px] text-slate-600 mt-0.5">សំណើជួសជុល</div>
        </a>
    </div>

    <!-- Recent Invoices -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">វិក្កយបត្រថ្មីៗ</h2>
            <a href="{{ route('portal.invoices') }}" class="text-xs text-indigo-600 font-medium">មើលទាំងអស់ →</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($recentInvoices as $inv)
                @php
                    $badge = match($inv->status) {
                        'paid' => 'bg-emerald-50 text-emerald-700',
                        'partial' => 'bg-sky-50 text-sky-700',
                        'overdue' => 'bg-rose-50 text-rose-700',
                        default => 'bg-amber-50 text-amber-700',
                    };
                @endphp
                <a href="{{ route('portal.invoices.show', $inv) }}" class="flex items-center justify-between px-4 py-3 hover:bg-slate-50">
                    <div>
                        <div class="text-sm font-semibold text-slate-800">{{ $inv->room?->full_label }} • {{ $inv->billing_month }}</div>
                        <div class="text-[11px] text-slate-500">{{ $inv->invoice_no }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-bold text-slate-800">${{ number_format((float) $inv->total_amount, 2) }}</div>
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold uppercase {{ $badge }}">{{ $inv->status }}</span>
                    </div>
                </a>
            @empty
                <div class="px-4 py-8 text-center text-xs text-slate-400">មិនទាន់មានវិក្កយបត្រទេ។</div>
            @endforelse
        </div>
    </div>

    <!-- Telegram Status Banner -->
    <a href="{{ route('portal.profile') }}" class="flex items-center justify-between bg-white rounded-2xl border border-slate-200 px-4 py-3 shadow-sm">
        <div class="text-xs">
            <div class="font-semibold text-slate-800">Telegram Notification</div>
            <div class="text-slate-500">{{ $tenant->isTelegramLinked() ? 'បានភ្ជាប់រួចរាល់ (ទទួលវិក្កយបត្រស្វ័យប្រវត្តិ)' : 'មិនទាន់ភ្ជាប់ — ចុចដើម្បីភ្ជាប់ Telegram' }}</div>
        </div>
        <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $tenant->isTelegramLinked() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
            {{ $tenant->isTelegramLinked() ? 'Linked' : 'Connect' }}
        </span>
    </a>
@endsection

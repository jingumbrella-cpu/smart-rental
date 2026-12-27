@extends('layouts.portal')

@section('title', 'វិក្កយបត្រ')
@section('header', 'វិក្កយបត្ររបស់ខ្ញុំ')

@section('content')
    <div class="flex gap-2">
        @foreach (['' => 'ទាំងអស់', 'unpaid' => 'មិនទាន់បង់', 'paid' => 'បង់រួច'] as $val => $label)
            <a href="{{ route('portal.invoices', $val ? ['status' => $val] : []) }}"
               class="flex-1 text-center py-2 rounded-xl text-xs font-semibold border transition {{ $filter === $val ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="space-y-2.5">
        @forelse ($invoices as $inv)
            @php
                $badge = match($inv->status) {
                    'paid' => 'bg-emerald-50 text-emerald-700',
                    'partial' => 'bg-sky-50 text-sky-700',
                    'overdue' => 'bg-rose-50 text-rose-700',
                    default => 'bg-amber-50 text-amber-700',
                };
            @endphp
            <a href="{{ route('portal.invoices.show', $inv) }}" class="block bg-white rounded-2xl border border-slate-200 p-4 shadow-sm hover:border-indigo-300">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-xs font-semibold text-indigo-600">បន្ទប់ {{ $inv->room?->full_label }} • {{ $inv->billing_month }}</div>
                        <div class="text-sm font-bold text-slate-800 mt-0.5">{{ $inv->invoice_no }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">ផុតកំណត់: {{ optional($inv->due_date)->format('d M Y') }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-base font-bold text-slate-800">${{ number_format((float) $inv->total_amount, 2) }}</div>
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold uppercase {{ $badge }}">{{ $inv->status }}</span>
                        @if ($inv->balance_due > 0 && $inv->paid_amount > 0)
                            <div class="text-[10px] text-rose-600 mt-0.5">ខ្វះ ${{ number_format($inv->balance_due, 2) }}</div>
                        @endif
                    </div>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-xs text-slate-400">
                មិនមានវិក្កយបត្រទេ។
            </div>
        @endforelse
    </div>

    <div>{{ $invoices->links() }}</div>
@endsection

@extends('layouts.app')

@section('title', 'ផ្ទៀងផ្ទាត់ការបង់ប្រាក់ (Payments)')
@section('header', 'ផ្ទៀងផ្ទាត់បង្កាន់ដៃបង់ប្រាក់ (Payment Slips)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex gap-2">
            @foreach (['' => 'ទាំងអស់', 'pending' => "រង់ចាំអនុម័ត ({$pendingCount})", 'approved' => 'អនុម័តរួច', 'rejected' => 'បដិសេធ'] as $val => $label)
                <a href="{{ route('payments.index', $val ? ['status' => $val] : []) }}"
                   class="px-3.5 py-2 rounded-lg text-sm font-medium border transition {{ request('status', '') === $val ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">វិក្កយបត្រ / បន្ទប់</th>
                        <th class="px-4 py-3">អ្នកជួល</th>
                        <th class="px-4 py-3 text-right">ទឹកប្រាក់</th>
                        <th class="px-4 py-3">Slip</th>
                        <th class="px-4 py-3">ស្ថានភាព</th>
                        <th class="px-4 py-3 text-right">សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($payments as $p)
                        @php
                            $badge = match($p->status) {
                                'approved' => 'bg-emerald-50 text-emerald-700',
                                'rejected' => 'bg-rose-50 text-rose-700',
                                default => 'bg-amber-50 text-amber-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('invoices.show', $p->invoice) }}" class="font-medium text-indigo-600 hover:underline">{{ $p->invoice->invoice_no }}</a>
                                <div class="text-xs text-slate-500">{{ $p->invoice->room->full_label }} • {{ $p->payment_date->format('d M Y H:i') }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $p->tenant?->full_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right font-semibold">${{ number_format($p->amount, 2) }}</td>
                            <td class="px-4 py-3">
                                @if ($p->slip_image_path)
                                    <a href="{{ asset('storage/' . $p->slip_image_path) }}" target="_blank" class="text-xs text-indigo-600 hover:underline">មើលរូបភាព</a>
                                @else
                                    <span class="text-xs text-slate-400">គ្មានរូប</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $badge }}">{{ $p->status }}</span>
                                @if ($p->rejection_reason)
                                    <div class="text-[11px] text-rose-500 mt-1">{{ $p->rejection_reason }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($p->status === 'pending')
                                    <form action="{{ route('payments.approve', $p) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium">អនុម័ត</button>
                                    </form>
                                    <form action="{{ route('payments.reject', $p) }}" method="POST" class="inline" onsubmit="return confirm('បដិសេធបង្កាន់ដៃនេះ?')">
                                        @csrf
                                        <input type="hidden" name="rejection_reason" value="រូបភាព Slip មិនច្បាស់ ឬទឹកប្រាក់មិនត្រឹមត្រូវ">
                                        <button type="submit" class="px-3 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-medium">បដិសេធ</button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">{{ $p->verifier?->name ?? 'System' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">គ្មានទិន្នន័យការបង់ប្រាក់ទេ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $payments->links() }}</div>
@endsection

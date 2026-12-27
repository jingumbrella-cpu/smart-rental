@extends('layouts.portal')

@section('title', 'សំណើកក់បន្ទប់')
@section('header', 'ប្រវត្តិកក់បន្ទប់របស់ខ្ញុំ')

@section('content')
    <div class="flex items-center justify-between">
        <a href="{{ route('portal.rooms') }}" class="text-xs font-semibold text-indigo-600 hover:underline">← ស្វែងរកបន្ទប់ទំនេរ</a>
    </div>

    <div class="space-y-3">
        @forelse ($bookings as $b)
            @php
                $badge = match($b->status) {
                    'approved' => 'bg-emerald-50 text-emerald-700',
                    'rejected' => 'bg-rose-50 text-rose-700',
                    'cancelled' => 'bg-slate-100 text-slate-600',
                    default => 'bg-amber-50 text-amber-700',
                };
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-[11px] text-slate-500">{{ $b->booking_no }}</div>
                        <div class="text-sm font-bold text-slate-800 mt-0.5">បន្ទប់ {{ $b->room?->full_label }}</div>
                        <div class="text-xs text-slate-600 mt-1">
                            ចូលនៅ: <strong>{{ $b->move_in_date->format('d M Y') }}</strong> • {{ $b->duration_months }} ខែ
                        </div>
                        <div class="text-xs text-slate-500">ថ្លៃជួល: ${{ number_format((float) $b->monthly_rent, 2) }} • ប្រាក់កក់: ${{ number_format((float) $b->deposit_amount, 2) }}</div>
                    </div>
                    <span class="text-[10px] px-2.5 py-0.5 rounded-full font-semibold uppercase {{ $badge }}">{{ $b->status }}</span>
                </div>

                @if ($b->contract)
                    <div class="mt-2.5 text-xs bg-emerald-50 text-emerald-800 rounded-xl px-3 py-2">
                        ✅ កុងត្រាបានបង្កើត៖ <strong>{{ $b->contract->contract_no }}</strong>
                    </div>
                @endif
                @if ($b->rejection_reason)
                    <div class="mt-2.5 text-xs bg-rose-50 text-rose-700 rounded-xl px-3 py-2">
                        មូលហេតុ៖ {{ $b->rejection_reason }}
                    </div>
                @endif

                @if ($b->status === 'pending')
                    <form action="{{ route('portal.bookings.cancel', $b) }}" method="POST" class="mt-3" onsubmit="return confirm('បោះបង់សំណើកក់នេះ?')">
                        @csrf
                        <button type="submit" class="w-full py-2 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold">
                            បោះបង់សំណើកក់
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-xs text-slate-400">
                មិនទាន់មានសំណើកក់បន្ទប់ទេ។
            </div>
        @endforelse
    </div>

    <div>{{ $bookings->links() }}</div>
@endsection

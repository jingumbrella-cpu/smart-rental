@extends('layouts.app')

@section('title', 'សំណើកក់បន្ទប់ (Bookings)')
@section('header', 'ផ្ទៀងផ្ទាត់សំណើកក់បន្ទប់ (Room Bookings)')

@section('content')
    <div class="flex flex-wrap gap-2 mb-5">
        @foreach (['' => 'ទាំងអស់', 'pending' => "រង់ចាំអនុម័ត ({$pendingCount})", 'approved' => 'អនុម័តរួច', 'rejected' => 'បដិសេធ', 'cancelled' => 'បានបោះបង់'] as $val => $label)
            <a href="{{ route('bookings.index', $val ? ['status' => $val] : []) }}"
               class="px-3.5 py-2 rounded-lg text-sm font-medium border transition {{ request('status', '') === $val ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="space-y-4">
        @forelse ($bookings as $b)
            @php
                $badge = match($b->status) {
                    'approved' => 'bg-emerald-50 text-emerald-700',
                    'rejected' => 'bg-rose-50 text-rose-700',
                    'cancelled' => 'bg-slate-100 text-slate-600',
                    default => 'bg-amber-50 text-amber-700',
                };
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1 flex-1 min-w-[260px]">
                        <div class="flex items-center gap-2 text-xs text-slate-500">
                            <span class="font-bold text-slate-800">{{ $b->booking_no }}</span>
                            <span class="px-2 py-0.5 rounded-full font-semibold uppercase {{ $badge }}">{{ $b->status }}</span>
                        </div>
                        <div class="text-base font-bold text-slate-800">
                            បន្ទប់ {{ $b->room?->full_label }} —
                            <a href="{{ route('tenants.show', $b->tenant) }}" class="text-indigo-600 hover:underline">{{ $b->tenant?->full_name }}</a>
                            <span class="text-xs font-normal text-slate-500">({{ $b->tenant?->phone }})</span>
                        </div>
                        <div class="text-xs text-slate-600">
                            ថ្ងៃចូល: <strong>{{ $b->move_in_date->format('d M Y') }}</strong> • រយៈពេល: <strong>{{ $b->duration_months }} ខែ</strong> •
                            ថ្លៃជួល: <strong>${{ number_format((float) $b->monthly_rent, 2) }}</strong> •
                            ប្រាក់កក់: <strong>${{ number_format((float) $b->deposit_amount, 2) }}</strong>
                        </div>
                        <div class="flex flex-wrap gap-3 pt-1 text-xs">
                            @if ($b->tenant?->id_card_image_path)
                                <a href="{{ asset('storage/' . $b->tenant->id_card_image_path) }}" target="_blank" class="text-indigo-600 font-medium hover:underline">🪪 មើលអត្តសញ្ញាណប័ណ្ណ (ID Card)</a>
                            @else
                                <span class="text-rose-500">⚠️ គ្មានរូប ID Card</span>
                            @endif
                            @if ($b->slip_image_path)
                                <a href="{{ asset('storage/' . $b->slip_image_path) }}" target="_blank" class="text-emerald-600 font-medium hover:underline">🧾 មើល Slip ប្រាក់កក់</a>
                            @endif
                            @if ($b->contract)
                                <a href="{{ route('contracts.show', $b->contract) }}" class="text-emerald-700 font-semibold hover:underline">📄 កុងត្រា {{ $b->contract->contract_no }}</a>
                            @endif
                        </div>
                        @if ($b->rejection_reason)
                            <div class="text-xs text-rose-600 pt-1">មូលហេតុ៖ {{ $b->rejection_reason }}</div>
                        @endif
                    </div>

                    @if ($b->status === 'pending')
                        <div class="flex flex-wrap items-center gap-2">
                            <form action="{{ route('bookings.approve', $b) }}" method="POST" onsubmit="return confirm('អនុម័តការកក់ និងបង្កើតកុងត្រាជួលដោយស្វ័យប្រវត្តិ?')">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm">
                                    ✓ អនុម័ត &amp; បង្កើតកុងត្រា
                                </button>
                            </form>
                            <form action="{{ route('bookings.reject', $b) }}" method="POST" onsubmit="return confirm('បដិសេធសំណើកក់នេះ?')">
                                @csrf
                                <input type="hidden" name="rejection_reason" value="ឯកសារអត្តសញ្ញាណប័ណ្ណ ឬប្រាក់កក់មិនគ្រប់គ្រាន់">
                                <button type="submit" class="px-3.5 py-2 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold">
                                    បដិសេធ
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-400">គ្មានសំណើកក់បន្ទប់ទេ។</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $bookings->links() }}</div>
@endsection

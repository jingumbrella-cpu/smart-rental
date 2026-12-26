@extends('layouts.app')

@section('title', 'កត់កុងទ័រ (Meters)')
@section('header', 'កត់លេខកុងទ័រទឹកភ្លើង (Tablet-Friendly)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <form method="GET" class="flex items-center gap-2">
            <label class="text-sm font-medium text-slate-600">ខែវិក្កយបត្រ:</label>
            <input type="month" name="month" value="{{ $billingMonth }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm">បង្ហាញ</button>
        </form>

        <form action="{{ route('invoices.generate') }}" method="POST" class="flex items-center gap-2">
            @csrf
            <input type="hidden" name="billing_month" value="{{ $billingMonth }}">
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium shadow-sm">
                ⚡ គណនាវិក្កយបត្រខែ {{ $billingMonth }}
            </button>
        </form>
    </div>

    <form action="{{ route('meters.store-bulk') }}" method="POST" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        @csrf
        <input type="hidden" name="billing_month" value="{{ $billingMonth }}">

        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <label class="text-sm text-slate-600">ថ្ងៃកត់ត្រា:</label>
                <input type="date" name="reading_date" value="{{ now()->toDateString() }}" required class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm">
            </div>
            <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium shadow-sm">
                រក្សាទុកកុងទ័រទាំងអស់
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">បន្ទប់ / អ្នកជួល</th>
                        <th class="px-4 py-3">ភ្លើងចាស់ (kWh)</th>
                        <th class="px-4 py-3">ភ្លើងថ្មី (kWh)</th>
                        <th class="px-4 py-3 text-center">ប្រើ</th>
                        <th class="px-4 py-3">ទឹកចាស់ (m³)</th>
                        <th class="px-4 py-3">ទឹកថ្មី (m³)</th>
                        <th class="px-4 py-3 text-center">ប្រើ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rooms as $i => $room)
                        @php
                            $prevE = (float) $room->suggested_prev_electricity;
                            $currE = (float) ($room->current_reading?->curr_electricity ?? $prevE);
                            $prevW = (float) $room->suggested_prev_water;
                            $currW = (float) ($room->current_reading?->curr_water ?? $prevW);
                        @endphp
                        <tr x-data="{ pe: {{ $prevE }}, ce: {{ $currE }}, pw: {{ $prevW }}, cw: {{ $currW }} }" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <input type="hidden" name="readings[{{ $i }}][room_id]" value="{{ $room->id }}">
                                <div class="font-semibold text-slate-800">{{ $room->full_label }}</div>
                                <div class="text-xs text-slate-500">{{ $room->activeContract?->tenant?->full_name ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" step="0.01" min="0" x-model.number="pe" name="readings[{{ $i }}][prev_electricity]" class="w-24 px-2.5 py-2 rounded-lg border border-slate-300 text-sm bg-slate-50">
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" step="0.01" min="0" x-model.number="ce" name="readings[{{ $i }}][curr_electricity]" class="w-24 px-2.5 py-2 rounded-lg border border-indigo-300 text-sm font-medium focus:ring-2 focus:ring-indigo-500 outline-none">
                            </td>
                            <td class="px-4 py-3 text-center font-semibold" :class="ce < pe ? 'text-rose-600' : 'text-indigo-600'" x-text="(ce - pe).toFixed(1)"></td>
                            <td class="px-4 py-3">
                                <input type="number" step="0.01" min="0" x-model.number="pw" name="readings[{{ $i }}][prev_water]" class="w-24 px-2.5 py-2 rounded-lg border border-slate-300 text-sm bg-slate-50">
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" step="0.01" min="0" x-model.number="cw" name="readings[{{ $i }}][curr_water]" class="w-24 px-2.5 py-2 rounded-lg border border-sky-300 text-sm font-medium focus:ring-2 focus:ring-sky-500 outline-none">
                            </td>
                            <td class="px-4 py-3 text-center font-semibold" :class="cw < pw ? 'text-rose-600' : 'text-sky-600'" x-text="(cw - pw).toFixed(1)"></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">គ្មានបន្ទប់ដែលមានអ្នកជួលទេ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>
@endsection

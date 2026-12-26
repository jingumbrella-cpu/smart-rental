@extends('layouts.app')

@section('title', $invoice->invoice_no)
@section('header', 'វិក្កយបត្រ: ' . $invoice->invoice_no)

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">{{ $invoice->room->full_label }} — {{ $invoice->tenant->full_name }}</h2>
                    <p class="text-xs text-slate-500">ខែ {{ $invoice->billing_month }} • ថ្ងៃផុតកំណត់ {{ optional($invoice->due_date)->format('d M Y') }}</p>
                </div>
                <span class="text-xs px-3 py-1 rounded-full font-semibold {{ $invoice->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                    {{ strtoupper($invoice->status) }}
                </span>
            </div>

            <table class="w-full text-sm mt-4">
                <tbody class="divide-y divide-slate-100">
                    <tr><td class="py-2.5 text-slate-600">ថ្លៃឈ្នួលបន្ទប់ (Room Rent)</td><td class="py-2.5 text-right font-medium">${{ number_format($invoice->room_rent, 2) }}</td></tr>
                    <tr>
                        <td class="py-2.5 text-slate-600">
                            ថ្លៃអគ្គិសនី (Electricity)
                            @if ($invoice->meterReading)
                                <span class="text-xs text-slate-400">({{ $invoice->meterReading->prev_electricity }} → {{ $invoice->meterReading->curr_electricity }} = {{ $invoice->meterReading->electricity_usage }} kWh)</span>
                            @endif
                        </td>
                        <td class="py-2.5 text-right font-medium">${{ number_format($invoice->electricity_cost, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-slate-600">
                            ថ្លៃទឹក (Water)
                            @if ($invoice->meterReading)
                                <span class="text-xs text-slate-400">({{ $invoice->meterReading->prev_water }} → {{ $invoice->meterReading->curr_water }} = {{ $invoice->meterReading->water_usage }} m³)</span>
                            @endif
                        </td>
                        <td class="py-2.5 text-right font-medium">${{ number_format($invoice->water_cost, 2) }}</td>
                    </tr>
                    <tr><td class="py-2.5 text-slate-600">សេវាបន្ថែម (Extra Services)</td><td class="py-2.5 text-right font-medium">${{ number_format($invoice->extra_services, 2) }}</td></tr>
                    <tr class="text-base font-bold text-slate-800"><td class="py-3">សរុប (Total)</td><td class="py-3 text-right">${{ number_format($invoice->total_amount, 2) }}</td></tr>
                    <tr class="text-emerald-600"><td class="py-1.5">បានបង់ (Paid)</td><td class="py-1.5 text-right">${{ number_format($invoice->paid_amount, 2) }}</td></tr>
                    <tr class="text-rose-600 font-semibold"><td class="py-1.5">នៅខ្វះ (Balance Due)</td><td class="py-1.5 text-right">${{ number_format($invoice->balance_due, 2) }}</td></tr>
                </tbody>
            </table>

            <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap gap-2">
                <a href="{{ route('invoices.pdf', $invoice) }}" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium">ទាញយក PDF</a>
                <form action="{{ route('invoices.dispatch-single', $invoice) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">🚀 ផ្ញើតាម Queue / Telegram</button>
                </form>
            </div>
        </div>

        <!-- Record Payment & KHQR -->
        <div class="space-y-6">
            @if ($invoice->balance_due > 0)
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                    <h3 class="font-semibold text-sm text-slate-800 mb-3">កត់ត្រាការបង់ប្រាក់</h3>
                    <form action="{{ route('invoices.pay', $invoice) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs text-slate-500 mb-1">ចំនួនទឹកប្រាក់ ($)</label>
                            <input type="number" step="0.01" name="amount" value="{{ $invoice->balance_due }}" max="{{ $invoice->balance_due }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-500 mb-1">វិធីបង់ប្រាក់</label>
                            <select name="payment_method" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                                <option value="khqr">KHQR</option>
                                <option value="cash">Cash (សាច់ប្រាក់)</option>
                                <option value="bank_transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium">កត់ត្រាថាបានបង់</button>
                    </form>
                </div>
            @endif

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-center">
                <h3 class="font-semibold text-sm text-slate-800 mb-2">{{ config('rental.khqr.bank_name') }}</h3>
                @if (file_exists(public_path(config('rental.khqr.image_path'))))
                    <img src="{{ asset(config('rental.khqr.image_path')) }}" alt="KHQR" class="mx-auto w-44 rounded border border-slate-200">
                @else
                    <div class="py-6 px-3 bg-slate-50 border border-dashed border-slate-300 rounded-lg text-xs text-slate-500">
                        ដាក់រូប KHQR នៅ <code>public/{{ config('rental.khqr.image_path') }}</code>
                    </div>
                @endif
                <div class="mt-2 text-xs font-medium text-slate-700">{{ config('rental.khqr.account_name') }}</div>
            </div>
        </div>
    </div>
@endsection

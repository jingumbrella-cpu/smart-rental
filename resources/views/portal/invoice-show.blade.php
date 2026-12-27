@extends('layouts.portal')

@section('title', $invoice->invoice_no)
@section('header', $invoice->invoice_no)

@section('content')
    <a href="{{ route('portal.invoices') }}" class="inline-flex items-center text-xs text-indigo-600 font-medium">← ត្រឡប់ទៅវិក្កយបត្រ</a>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-start justify-between pb-3 border-b border-slate-100">
            <div>
                <div class="text-base font-bold text-slate-800">បន្ទប់ {{ $invoice->room?->full_label }}</div>
                <div class="text-xs text-slate-500">ខែ {{ $invoice->billing_month }} • ផុត {{ optional($invoice->due_date)->format('d M Y') }}</div>
            </div>
            <span class="text-[11px] px-2.5 py-1 rounded-full font-semibold uppercase {{ $invoice->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                {{ $invoice->status }}
            </span>
        </div>

        <dl class="divide-y divide-slate-100 text-xs mt-2">
            <div class="py-2 flex justify-between"><dt class="text-slate-500">ថ្លៃបន្ទប់ (Room Rent)</dt><dd class="font-semibold">${{ number_format((float) $invoice->room_rent, 2) }}</dd></div>
            <div class="py-2 flex justify-between">
                <dt class="text-slate-500">
                    អគ្គិសនី
                    @if ($invoice->meterReading)
                        <span class="text-slate-400">({{ $invoice->meterReading->electricity_usage }} kWh)</span>
                    @endif
                </dt>
                <dd class="font-semibold">${{ number_format((float) $invoice->electricity_cost, 2) }}</dd>
            </div>
            <div class="py-2 flex justify-between">
                <dt class="text-slate-500">
                    ទឹកស្អាត
                    @if ($invoice->meterReading)
                        <span class="text-slate-400">({{ $invoice->meterReading->water_usage }} m³)</span>
                    @endif
                </dt>
                <dd class="font-semibold">${{ number_format((float) $invoice->water_cost, 2) }}</dd>
            </div>
            <div class="py-2 flex justify-between"><dt class="text-slate-500">សេវាបន្ថែម</dt><dd class="font-semibold">${{ number_format((float) $invoice->extra_services, 2) }}</dd></div>
            <div class="py-2.5 flex justify-between text-sm font-bold text-slate-800"><dt>សរុប (Total)</dt><dd>${{ number_format((float) $invoice->total_amount, 2) }}</dd></div>
            <div class="py-1.5 flex justify-between text-emerald-600"><dt>បានបង់ (Paid)</dt><dd>${{ number_format((float) $invoice->paid_amount, 2) }}</dd></div>
            <div class="py-1.5 flex justify-between text-rose-600 font-bold"><dt>នៅខ្វះ (Balance Due)</dt><dd>${{ number_format($invoice->balance_due, 2) }}</dd></div>
        </dl>

        <a href="{{ route('portal.invoices.pdf', $invoice) }}"
           class="mt-3 block w-full text-center py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
            📄 ទាញយកវិក្កយបត្រ PDF (ខ្មែរ + KHQR)
        </a>
    </div>

    @if ($invoice->balance_due > 0)
        <!-- KHQR & Slip Upload -->
        <div class="bg-white rounded-2xl border border-indigo-200 p-4 shadow-sm space-y-4">
            <div class="text-center">
                <h2 class="text-sm font-bold text-slate-800">ស្កេន KHQR ដើម្បីទូទាត់</h2>
                <p class="text-[11px] text-slate-500">{{ config('rental.khqr.bank_name') }} — {{ config('rental.khqr.account_name') }}</p>
                @if (file_exists(public_path(config('rental.khqr.image_path'))))
                    <img src="{{ asset(config('rental.khqr.image_path')) }}" alt="KHQR" class="mx-auto mt-2 w-48 rounded-xl border border-slate-200 p-1">
                @endif
            </div>

            <form action="{{ route('portal.invoices.slip', $invoice) }}" method="POST" enctype="multipart/form-data" class="space-y-3 pt-3 border-t border-slate-100">
                @csrf
                <h3 class="text-xs font-bold text-indigo-700">បញ្ជូនរូបភាពបង្កាន់ដៃ (Upload Payment Slip)</h3>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] text-slate-600 mb-1">ចំនួនទឹកប្រាក់ ($)</label>
                        <input type="number" step="0.01" name="amount" value="{{ $invoice->balance_due }}" max="{{ $invoice->balance_due }}" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-600 mb-1">វិធីបង់ប្រាក់</label>
                        <select name="payment_method" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                            <option value="khqr">KHQR</option>
                            <option value="bank_transfer">Bank Transfer</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] text-slate-600 mb-1">រូបភាព Slip (JPG / PNG) *</label>
                    <input type="file" name="slip" accept="image/*" required
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-semibold">
                </div>

                <input type="text" name="notes" placeholder="ចំណាំ (ស្រេចចិត្ត)..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow">
                    ផ្ញើ Slip សម្រាប់ផ្ទៀងផ្ទាត់
                </button>
            </form>
        </div>
    @endif

    @if ($invoice->payments->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 mb-2">ប្រវត្តិផ្ញើ Slip &amp; ការបង់ប្រាក់</h3>
            <div class="divide-y divide-slate-100 text-xs">
                @foreach ($invoice->payments as $p)
                    <div class="py-2 flex items-center justify-between">
                        <div>
                            <div class="font-semibold">${{ number_format((float) $p->amount, 2) }} ({{ strtoupper($p->payment_method) }})</div>
                            <div class="text-[11px] text-slate-400">{{ $p->payment_date->format('d M Y H:i') }}</div>
                            @if ($p->rejection_reason)
                                <div class="text-[11px] text-rose-500">{{ $p->rejection_reason }}</div>
                            @endif
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase {{ $p->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($p->status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                            {{ $p->status }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection

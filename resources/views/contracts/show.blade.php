@extends('layouts.app')

@section('title', $contract->contract_no)
@section('header', 'កុងត្រាជួល: ' . $contract->contract_no)

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">{{ $contract->room->full_label }} — {{ $contract->tenant->full_name }}</h2>
                    <p class="text-xs text-slate-500">{{ $contract->room->building->name }} • {{ $contract->tenant->phone }}</p>
                </div>
                <span class="text-xs px-3 py-1 rounded-full font-semibold {{ $contract->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ strtoupper($contract->status) }}</span>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div><dt class="text-xs text-slate-500">ថ្ងៃចូលស្នាក់នៅ</dt><dd class="font-medium mt-0.5">{{ $contract->start_date->format('d M Y') }}</dd></div>
                <div><dt class="text-xs text-slate-500">ថ្ងៃផុតកំណត់</dt><dd class="font-medium mt-0.5">{{ $contract->end_date->format('d M Y') }}</dd></div>
                <div><dt class="text-xs text-slate-500">ថ្លៃជួលប្រចាំខែ</dt><dd class="font-semibold text-indigo-600 mt-0.5">${{ number_format($contract->monthly_rent, 2) }}</dd></div>
                <div><dt class="text-xs text-slate-500">ប្រាក់កក់ (Deposit)</dt><dd class="font-medium mt-0.5">${{ number_format($contract->deposit_amount, 2) }}</dd></div>
                <div><dt class="text-xs text-slate-500">សេវាបន្ថែម/ខែ</dt><dd class="font-medium mt-0.5">${{ number_format($contract->extra_service_fee, 2) }}</dd></div>
                <div><dt class="text-xs text-slate-500">ថ្ងៃចេញវិក្កយបត្រ</dt><dd class="font-medium mt-0.5">រៀងរាល់ថ្ងៃទី {{ $contract->billing_day }}</dd></div>
            </dl>

            <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap gap-2">
                <a href="{{ route('contracts.edit', $contract) }}" class="px-4 py-2 rounded-lg border border-slate-200 hover:bg-slate-50 text-sm font-medium">កែប្រែ</a>
                <a href="{{ route('tenants.show', $contract->tenant) }}" class="px-4 py-2 rounded-lg border border-indigo-200 text-indigo-600 hover:bg-indigo-50 text-sm font-medium">មើលអ្នកជួល</a>
                @if ($contract->status === 'active')
                    <form action="{{ route('contracts.terminate', $contract) }}" method="POST" onsubmit="return confirm('បញ្ចប់កុងត្រា និងប្តូរបន្ទប់ទៅ Available?')">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium">បញ្ចប់កុងត្រា</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-semibold text-sm text-slate-800 mb-3">QR ភ្ជាប់ Telegram អ្នកជួល</h2>
            @if ($contract->tenant->telegram_deep_link)
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($contract->tenant->telegram_deep_link) }}"
                     alt="Telegram QR" class="mx-auto rounded border border-slate-200 p-1 mb-3">
                <p class="text-xs text-center text-indigo-600 break-all">{{ $contract->tenant->telegram_deep_link }}</p>
            @else
                <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 text-center text-xs text-slate-500">
                    Token: <code class="font-semibold text-slate-800 break-all">/start {{ $contract->tenant->link_token }}</code>
                    <div class="mt-2">កំណត់ <code>TELEGRAM_BOT_USERNAME</code> ក្នុង <code>.env</code> សម្រាប់ QR ពេញលេញ។</div>
                </div>
            @endif
        </div>
    </div>
@endsection

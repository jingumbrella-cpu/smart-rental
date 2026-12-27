@extends('layouts.portal')

@section('title', 'កុងត្រាជួល')
@section('header', 'កុងត្រាជួលរបស់ខ្ញុំ')

@section('content')
    <div class="space-y-3">
        @forelse ($contracts as $c)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="flex items-start justify-between pb-3 border-b border-slate-100">
                    <div>
                        <div class="text-sm font-bold text-slate-800">បន្ទប់ {{ $c->room?->full_label }}</div>
                        <div class="text-[11px] text-slate-500">{{ $c->room?->building?->name }} • {{ $c->contract_no }}</div>
                    </div>
                    <span class="text-[10px] px-2.5 py-1 rounded-full font-semibold uppercase {{ $c->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                        {{ $c->status }}
                    </span>
                </div>
                <dl class="grid grid-cols-2 gap-3 text-xs mt-3">
                    <div><dt class="text-slate-400">ថ្ងៃចូល</dt><dd class="font-semibold">{{ $c->start_date->format('d M Y') }}</dd></div>
                    <div><dt class="text-slate-400">ថ្ងៃផុតកំណត់</dt><dd class="font-semibold">{{ $c->end_date->format('d M Y') }}</dd></div>
                    <div><dt class="text-slate-400">ថ្លៃជួល/ខែ</dt><dd class="font-bold text-indigo-600">${{ number_format((float) $c->monthly_rent, 2) }}</dd></div>
                    <div><dt class="text-slate-400">ប្រាក់កក់</dt><dd class="font-semibold">${{ number_format((float) $c->deposit_amount, 2) }}</dd></div>
                    <div><dt class="text-slate-400">សេវាបន្ថែម/ខែ</dt><dd class="font-semibold">${{ number_format((float) $c->extra_service_fee, 2) }}</dd></div>
                    <div><dt class="text-slate-400">ថ្ងៃចេញវិក្កយបត្រ</dt><dd class="font-semibold">ថ្ងៃទី {{ $c->billing_day }}</dd></div>
                </dl>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-xs text-slate-400">
                មិនទាន់មានកុងត្រាជួលទេ។
            </div>
        @endforelse
    </div>
@endsection

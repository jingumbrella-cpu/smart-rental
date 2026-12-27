@extends('layouts.app')

@section('title', $tenant->full_name)
@section('header', 'ព័ត៌មានអ្នកជួល: ' . $tenant->full_name)

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Profile & Telegram Deep-Link -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-sm text-slate-800">ព័ត៌មានផ្ទាល់ខ្លួន</h2>
                    <a href="{{ route('tenants.edit', $tenant) }}" class="text-xs text-indigo-600 hover:underline">កែប្រែ</a>
                </div>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">ទូរស័ព្ទ:</dt><dd class="font-medium">{{ $tenant->phone }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">អ៊ីមែល:</dt><dd>{{ $tenant->email ?: '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">អត្តសញ្ញាណ:</dt><dd>{{ $tenant->national_id ?: '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">បន្ទាន់:</dt><dd>{{ $tenant->emergency_contact ?: '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">អាសយដ្ឋាន:</dt><dd>{{ $tenant->address ?: '—' }}</dd></div>
                </dl>
                @if ($tenant->id_card_image_path)
                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <div class="text-xs font-medium text-slate-500 mb-1.5">រូបភាពអត្តសញ្ញាណប័ណ្ណ (National ID Card)</div>
                        <a href="{{ asset('storage/' . $tenant->id_card_image_path) }}" target="_blank">
                            <img src="{{ asset('storage/' . $tenant->id_card_image_path) }}" alt="National ID Card" class="w-full max-h-40 object-contain rounded-lg border border-slate-200 bg-slate-50 p-1">
                        </a>
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h2 class="font-semibold text-sm text-slate-800 mb-2">Telegram Deep-Link</h2>
                @if ($tenant->isTelegramLinked())
                    <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs mb-3">
                        បានភ្ជាប់រួចរាល់ (Chat ID: <code>{{ $tenant->telegram_chat_id }}</code>)
                        @if ($tenant->telegram_username) • @{{ $tenant->telegram_username }} @endif
                    </div>
                @else
                    <p class="text-xs text-slate-500 mb-3">ឱ្យអ្នកជួលស្កេន QR ឬចុចលីងខាងក្រោមដើម្បីភ្ជាប់គណនី Telegram របស់ពួកគេ៖</p>
                @endif

                <div class="bg-slate-50 p-3 rounded-lg border border-slate-200 text-center">
                    @php $deepLink = $tenant->telegram_deep_link ?? "/start {$tenant->link_token}"; @endphp
                    @if ($tenant->telegram_deep_link)
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ urlencode($tenant->telegram_deep_link) }}"
                             alt="Telegram Deep-Link QR" class="mx-auto rounded bg-white p-1 border border-slate-200 mb-2">
                        <a href="{{ $tenant->telegram_deep_link }}" target="_blank" class="text-xs text-indigo-600 break-all hover:underline">{{ $tenant->telegram_deep_link }}</a>
                    @else
                        <div class="text-xs text-slate-500 mb-1">កំណត់ <code>TELEGRAM_BOT_USERNAME</code> ក្នុង <code>.env</code> ដើម្បីបង្កើត QR ពេញលេញ។</div>
                        <code class="text-xs font-semibold text-slate-800 break-all">/start {{ $tenant->link_token }}</code>
                    @endif
                </div>

                <form action="{{ route('tenants.regenerate-token', $tenant) }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-700">
                        បង្កើត Token ថ្មី
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-indigo-200 p-5 shadow-sm">
                <h2 class="font-semibold text-sm text-indigo-800 mb-2">Tenant Web App Portal (V2)</h2>
                <p class="text-xs text-slate-500 mb-3">សម្រាប់អ្នកជួលចូលមើលវិក្កយបត្រ បង់ KHQR និងរាយការណ៍ជួសជុលដោយមិនបាច់ប្រើ Telegram៖</p>
                <div class="space-y-2 text-xs">
                    <div>
                        <div class="text-slate-500">Login Phone:</div>
                        <code class="font-semibold text-slate-800">{{ $tenant->phone }}</code>
                    </div>
                    <div>
                        <div class="text-slate-500">Portal URL:</div>
                        <a href="{{ route('portal.login') }}" target="_blank" class="text-indigo-600 break-all hover:underline">{{ route('portal.login') }}</a>
                    </div>
                    @if ($tenant->portal_auto_login_url)
                        <div>
                            <div class="text-slate-500">One-Tap Magic Login Link:</div>
                            <a href="{{ $tenant->portal_auto_login_url }}" target="_blank" class="text-emerald-600 break-all hover:underline">{{ $tenant->portal_auto_login_url }}</a>
                        </div>
                    @endif
                </div>
                <form action="{{ route('tenants.reset-portal-password', $tenant) }}" method="POST" class="mt-3" onsubmit="return confirm('Reset Portal Password ទៅជាលេខទូរស័ព្ទ (ដកដកឃ្លា)?')">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-medium border border-indigo-200">
                        Reset Portal Password (= លេខទូរស័ព្ទ)
                    </button>
                </form>
            </div>
        </div>

        <!-- Contracts & Invoices -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="font-semibold text-sm text-slate-800">កុងត្រាជួល</h2>
                    <a href="{{ route('contracts.create') }}" class="text-xs text-indigo-600 hover:underline">+ បង្កើតកុងត្រា</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($tenant->contracts as $c)
                        <a href="{{ route('contracts.show', $c) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50 text-sm">
                            <div>
                                <div class="font-medium">{{ $c->contract_no }} — {{ $c->room->full_label }}</div>
                                <div class="text-xs text-slate-500">{{ $c->start_date->format('d M Y') }} → {{ $c->end_date->format('d M Y') }}</div>
                            </div>
                            <span class="text-xs px-2.5 py-1 rounded-full {{ $c->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $c->status }}</span>
                        </a>
                    @empty
                        <div class="px-5 py-6 text-center text-sm text-slate-400">គ្មានកុងត្រាទេ។</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="font-semibold text-sm text-slate-800">វិក្កយបត្រថ្មីៗ</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs text-slate-500">
                            <tr><th class="px-5 py-2.5">លេខ</th><th class="px-5 py-2.5">បន្ទប់</th><th class="px-5 py-2.5">ខែ</th><th class="px-5 py-2.5 text-right">សរុប</th><th class="px-5 py-2.5">ស្ថានភាព</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($tenant->invoices as $inv)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-2.5 font-medium"><a href="{{ route('invoices.show', $inv) }}" class="text-indigo-600 hover:underline">{{ $inv->invoice_no }}</a></td>
                                    <td class="px-5 py-2.5 text-xs font-medium text-slate-700">{{ $inv->room?->full_label ?? '—' }}</td>
                                    <td class="px-5 py-2.5">{{ $inv->billing_month }}</td>
                                    <td class="px-5 py-2.5 text-right">${{ number_format($inv->total_amount, 2) }}</td>
                                    <td class="px-5 py-2.5 text-xs uppercase">{{ $inv->status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-6 text-center text-slate-400">មិនទាន់មានវិក្កយបត្រទេ។</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

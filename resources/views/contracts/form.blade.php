@extends('layouts.app')

@section('title', $contract->exists ? 'កែប្រែកុងត្រា' : 'បង្កើតកុងត្រាថ្មី')
@section('header', $contract->exists ? 'កែប្រែកុងត្រាជួល' : 'បង្កើតកុងត្រាជួលថ្មី')

@section('content')
    <div class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <form action="{{ $contract->exists ? route('contracts.update', $contract) : route('contracts.store') }}" method="POST" class="space-y-4">
            @csrf
            @if ($contract->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">លេខកុងត្រា *</label>
                    <input type="text" name="contract_no" value="{{ old('contract_no', $contract->contract_no) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ថ្ងៃចេញវិក្កយបត្រ (1-28) *</label>
                    <input type="number" name="billing_day" min="1" max="28" value="{{ old('billing_day', $contract->billing_day ?? 1) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">បន្ទប់ *</label>
                    <select name="room_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected(old('room_id', $contract->room_id) == $room->id)>{{ $room->full_label }} — ${{ number_format($room->rent_price, 2) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">អ្នកជួល *</label>
                    <select name="tenant_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        @foreach ($tenants as $t)
                            <option value="{{ $t->id }}" @selected(old('tenant_id', $contract->tenant_id) == $t->id)>{{ $t->full_name }} ({{ $t->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ថ្ងៃចូលស្នាក់នៅ *</label>
                    <input type="date" name="start_date" value="{{ old('start_date', optional($contract->start_date)->format('Y-m-d')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ថ្ងៃផុតកំណត់ *</label>
                    <input type="date" name="end_date" value="{{ old('end_date', optional($contract->end_date)->format('Y-m-d')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ថ្លៃជួលប្រចាំខែ ($) *</label>
                    <input type="number" step="0.01" name="monthly_rent" value="{{ old('monthly_rent', $contract->monthly_rent) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ប្រាក់កក់ ($) *</label>
                    <input type="number" step="0.01" name="deposit_amount" value="{{ old('deposit_amount', $contract->deposit_amount ?? 0) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">សេវាបន្ថែម/ខែ (សំរាម, Wifi...) *</label>
                    <input type="number" step="0.01" name="extra_service_fee" value="{{ old('extra_service_fee', $contract->extra_service_fee ?? 0) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                @if ($contract->exists)
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">ស្ថានភាព *</label>
                        <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                            <option value="active" @selected(old('status', $contract->status) === 'active')>Active</option>
                            <option value="expired" @selected(old('status', $contract->status) === 'expired')>Expired</option>
                            <option value="terminated" @selected(old('status', $contract->status) === 'terminated')>Terminated</option>
                        </select>
                    </div>
                @endif
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">កំណត់ចំណាំ</label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">{{ old('notes', $contract->notes) }}</textarea>
            </div>

            <div class="pt-3 flex items-center gap-3">
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">រក្សាទុក</button>
                <a href="{{ route('contracts.index') }}" class="px-5 py-2 rounded-lg border border-slate-200 text-sm text-slate-600 hover:bg-slate-50">បោះបង់</a>
            </div>
        </form>
    </div>
@endsection

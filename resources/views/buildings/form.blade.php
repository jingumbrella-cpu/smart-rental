@extends('layouts.app')

@section('title', $building->exists ? 'កែប្រែអគារ' : 'បន្ថែមអគារថ្មី')
@section('header', $building->exists ? 'កែប្រែព័ត៌មានអគារ' : 'បន្ថែមអគារថ្មី')

@section('content')
    <div class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <form action="{{ $building->exists ? route('buildings.update', $building) : route('buildings.store') }}" method="POST" class="space-y-4">
            @csrf
            @if ($building->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1">ឈ្មោះអគារ *</label>
                    <input type="text" name="name" value="{{ old('name', $building->name) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">កូដអគារ *</label>
                    <input type="text" name="code" value="{{ old('code', $building->code) }}" required maxlength="20" placeholder="A" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm uppercase focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1">អាសយដ្ឋាន</label>
                    <input type="text" name="address" value="{{ old('address', $building->address) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ចំនួនជាន់ *</label>
                    <input type="number" name="floors" min="1" value="{{ old('floors', $building->floors ?? 1) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">តម្លៃភ្លើងលំនាំដើម ($/kWh) *</label>
                    <input type="number" step="0.0001" name="default_electricity_rate" value="{{ old('default_electricity_rate', $building->default_electricity_rate ?? 0.25) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ប្រភេទគណនាថ្លៃភ្លើង *</label>
                    <select name="electricity_rate_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        <option value="flat" @selected(old('electricity_rate_type', $building->electricity_rate_type) === 'flat')>Flat Rate (តម្លៃថេរ)</option>
                        <option value="tiered" @selected(old('electricity_rate_type', $building->electricity_rate_type) === 'tiered')>Tiered Rate (កាំតម្លៃ)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">តម្លៃទឹកលំនាំដើម ($/m³) *</label>
                    <input type="number" step="0.0001" name="default_water_rate" value="{{ old('default_water_rate', $building->default_water_rate ?? 0.60) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ប្រភេទគណនាថ្លៃទឹក *</label>
                    <select name="water_rate_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        <option value="flat" @selected(old('water_rate_type', $building->water_rate_type) === 'flat')>Flat Rate (តម្លៃថេរ)</option>
                        <option value="tiered" @selected(old('water_rate_type', $building->water_rate_type) === 'tiered')>Tiered Rate (កាំតម្លៃ)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">កំណត់ចំណាំ</label>
                <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">{{ old('description', $building->description) }}</textarea>
            </div>

            <div class="pt-3 flex items-center gap-3">
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium shadow-sm">រក្សាទុក</button>
                <a href="{{ route('buildings.index') }}" class="px-5 py-2 rounded-lg border border-slate-200 text-sm text-slate-600 hover:bg-slate-50">បោះបង់</a>
            </div>
        </form>
    </div>
@endsection

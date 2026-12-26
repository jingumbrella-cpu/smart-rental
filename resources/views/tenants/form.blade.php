@extends('layouts.app')

@section('title', $tenant->exists ? 'កែប្រែអ្នកជួល' : 'បន្ថែមអ្នកជួលថ្មី')
@section('header', $tenant->exists ? 'កែប្រែព័ត៌មានអ្នកជួល' : 'បន្ថែមអ្នកជួលថ្មី')

@section('content')
    <div class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <form action="{{ $tenant->exists ? route('tenants.update', $tenant) : route('tenants.store') }}" method="POST" class="space-y-4">
            @csrf
            @if ($tenant->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ឈ្មោះពេញ *</label>
                    <input type="text" name="full_name" value="{{ old('full_name', $tenant->full_name) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">លេខទូរស័ព្ទ *</label>
                    <input type="text" name="phone" value="{{ old('phone', $tenant->phone) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">អ៊ីមែល</label>
                    <input type="email" name="email" value="{{ old('email', $tenant->email) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">លេខអត្តសញ្ញាណប័ណ្ណ/Passport</label>
                    <input type="text" name="national_id" value="{{ old('national_id', $tenant->national_id) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ទំនាក់ទំនងបន្ទាន់</label>
                    <input type="text" name="emergency_contact" value="{{ old('emergency_contact', $tenant->emergency_contact) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">អាសយដ្ឋាន</label>
                    <input type="text" name="address" value="{{ old('address', $tenant->address) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>

            <div class="pt-3 flex items-center gap-3">
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">រក្សាទុក</button>
                <a href="{{ route('tenants.index') }}" class="px-5 py-2 rounded-lg border border-slate-200 text-sm text-slate-600 hover:bg-slate-50">បោះបង់</a>
            </div>
        </form>
    </div>
@endsection

@extends('layouts.app')

@section('title', $user->exists ? 'កែប្រែអ្នកប្រើប្រាស់' : 'បន្ថែមអ្នកប្រើប្រាស់ថ្មី')
@section('header', $user->exists ? 'កែប្រែអ្នកប្រើប្រាស់: ' . $user->name : 'បន្ថែមអ្នកប្រើប្រាស់ / បុគ្គលិកថ្មី')

@section('content')
    <div class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <form action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" method="POST" class="space-y-4">
            @csrf
            @if ($user->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ឈ្មោះពេញ *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">លេខទូរស័ព្ទ</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">អ៊ីមែល (សម្រាប់ Login) *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">តួនាទី (Role) *</label>
                    <select name="role" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        <option value="staff" @selected(old('role', $user->role) === 'staff')>Staff (បុគ្គលិកកត់កុងទ័រ & ប្រតិបត្តិការ)</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin (សិទ្ធិគ្រប់គ្រងទាំងអស់)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        ពាក្យសម្ងាត់ {{ $user->exists ? '(ទុកទទេបើមិនចង់ Reset)' : '*' }}
                    </label>
                    <input type="password" name="password" {{ $user->exists ? '' : 'required' }} minlength="8" autocomplete="new-password"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        បញ្ជាក់ពាក្យសម្ងាត់ {{ $user->exists ? '' : '*' }}
                    </label>
                    <input type="password" name="password_confirmation" {{ $user->exists ? '' : 'required' }} minlength="8" autocomplete="new-password"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>

            <div class="pt-1">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    គណនីសកម្ម (Active — អាច Login ចូលប្រព័ន្ធបាន)
                </label>
            </div>

            <div class="pt-3 flex items-center gap-3">
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">រក្សាទុក</button>
                <a href="{{ route('users.index') }}" class="px-5 py-2 rounded-lg border border-slate-200 text-sm text-slate-600 hover:bg-slate-50">បោះបង់</a>
            </div>
        </form>
    </div>
@endsection

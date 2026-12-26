@extends('layouts.app')

@section('title', 'គណនី & ប្ដូរពាក្យសម្ងាត់')
@section('header', 'គណនីរបស់ខ្ញុំ & ប្ដូរពាក្យសម្ងាត់ (Profile & Security)')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Profile Info -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h2 class="font-semibold text-base text-slate-800 mb-1">ព័ត៌មានផ្ទាល់ខ្លួន</h2>
            <p class="text-xs text-slate-500 mb-5">តួនាទី (Role): <span class="font-semibold uppercase text-indigo-600">{{ $user->role }}</span></p>

            <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ឈ្មោះ *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">អ៊ីមែល (មិនអាចកែបាន)</label>
                    <input type="email" value="{{ $user->email }}" disabled
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-200 bg-slate-50 text-slate-500 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">លេខទូរស័ព្ទ</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium shadow-sm">
                    រក្សាទុកព័ត៌មាន
                </button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h2 class="font-semibold text-base text-slate-800 mb-1">ប្ដូរពាក្យសម្ងាត់ (Change Password)</h2>
            <p class="text-xs text-slate-500 mb-5">ប្រើពាក្យសម្ងាត់ថ្មីយ៉ាងតិច 8 តួអក្សរដើម្បីសុវត្ថិភាព។</p>

            <form action="{{ route('profile.password') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ពាក្យសម្ងាត់បច្ចុប្បន្ន *</label>
                    <input type="password" name="current_password" required autocomplete="current-password"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ពាក្យសម្ងាត់ថ្មី *</label>
                    <input type="password" name="password" required autocomplete="new-password" minlength="8"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">បញ្ជាក់ពាក្យសម្ងាត់ថ្មី *</label>
                    <input type="password" name="password_confirmation" required autocomplete="new-password" minlength="8"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <button type="submit" class="px-5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium shadow-sm">
                    ប្ដូរពាក្យសម្ងាត់
                </button>
            </form>
        </div>
    </div>
@endsection

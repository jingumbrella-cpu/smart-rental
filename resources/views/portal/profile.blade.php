@extends('layouts.portal')

@section('title', 'គណនី')
@section('header', 'គណនីរបស់ខ្ញុំ')

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-800 mb-3">ព័ត៌មានអ្នកជួល</h2>
        <dl class="space-y-2 text-xs">
            <div class="flex justify-between"><dt class="text-slate-500">ឈ្មោះ:</dt><dd class="font-semibold">{{ $tenant->full_name }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">ទូរស័ព្ទ:</dt><dd class="font-semibold">{{ $tenant->phone }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">អ៊ីមែល:</dt><dd>{{ $tenant->email ?: '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">បន្ទប់កំពុងជួល:</dt><dd class="font-semibold text-indigo-600">{{ $tenant->active_room_labels }}</dd></div>
        </dl>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h2 class="text-sm font-bold text-slate-800">អត្តសញ្ញាណប័ណ្ណ (National ID Card)</h2>
            <a href="{{ route('portal.contracts') }}" class="text-[11px] text-indigo-600 font-medium">កុងត្រា →</a>
        </div>
        @if ($tenant->id_card_image_path)
            <a href="{{ asset('storage/' . $tenant->id_card_image_path) }}" target="_blank">
                <img src="{{ asset('storage/' . $tenant->id_card_image_path) }}" alt="National ID Card" class="w-full max-h-48 object-contain rounded-xl border border-slate-200 bg-slate-50 p-1">
            </a>
            <div class="text-[11px] text-emerald-600 mt-1.5 font-medium">✓ បានផ្ទៀងផ្ទាត់រូបភាព ID Card ({{ $tenant->national_id }})</div>
        @else
            <form action="{{ route('portal.profile.id-card') }}" method="POST" enctype="multipart/form-data" class="space-y-2.5">
                @csrf
                <p class="text-[11px] text-amber-700">សូម Upload រូបភាពអត្តសញ្ញាណប័ណ្ណ ដើម្បីអាចកក់បន្ទប់បាន។</p>
                <input type="text" name="national_id" value="{{ old('national_id', $tenant->national_id) }}" placeholder="លេខអត្តសញ្ញាណប័ណ្ណ *" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                <input type="file" name="id_card_image" accept="image/*" required class="w-full text-xs text-slate-600">
                <button type="submit" class="w-full py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">Upload ID Card</button>
            </form>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-800 mb-2">Telegram Notification</h2>
        @if ($tenant->isTelegramLinked())
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
                បានភ្ជាប់ Telegram រួចរាល់!
                @if ($tenant->telegram_username) (@{{ $tenant->telegram_username }}) @endif
            </div>
        @else
            <p class="text-xs text-slate-500 mb-3">ភ្ជាប់ Telegram ដើម្បីទទួលវិក្កយបត្រ PDF និងដំណឹងអនុម័តភ្លាមៗ៖</p>
            @if ($tenant->telegram_deep_link)
                <a href="{{ $tenant->telegram_deep_link }}" target="_blank"
                   class="block w-full text-center py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
                    ✈️ ភ្ជាប់គណនី Telegram
                </a>
            @endif
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-800 mb-3">ប្ដូរពាក្យសម្ងាត់ (Change Password)</h2>
        <form action="{{ route('portal.profile.password') }}" method="POST" class="space-y-3">
            @csrf @method('PUT')
            <div>
                <label class="block text-[11px] text-slate-600 mb-1">ពាក្យសម្ងាត់បច្ចុប្បន្ន *</label>
                <input type="password" name="current_password" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-[11px] text-slate-600 mb-1">ពាក្យសម្ងាត់ថ្មី (យ៉ាងតិច 6 តួ) *</label>
                <input type="password" name="password" minlength="6" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-[11px] text-slate-600 mb-1">បញ្ជាក់ពាក្យសម្ងាត់ថ្មី *</label>
                <input type="password" name="password_confirmation" minlength="6" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">
                រក្សាទុកពាក្យសម្ងាត់ថ្មី
            </button>
        </form>
    </div>
@endsection

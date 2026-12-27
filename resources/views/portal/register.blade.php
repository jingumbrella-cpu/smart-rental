<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <title>ចុះឈ្មោះអ្នកជួលថ្មី — {{ config('rental.company.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Kantumruy Pro', system-ui, sans-serif; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-900 via-indigo-800 to-slate-900 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-6 my-6">
        <div class="text-center mb-5">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-bold text-lg shadow-lg mb-2.5">SR</div>
            <h1 class="text-lg font-bold text-slate-800">ចុះឈ្មោះអ្នកជួលថ្មី</h1>
            <p class="text-xs text-slate-500 mt-1">តម្រូវឱ្យ Upload រូបភាពអត្តសញ្ញាណប័ណ្ណ (National ID Card) ដើម្បីកក់បន្ទប់</p>
        </div>

        @if ($selectedRoom)
            <div class="mb-4 px-3.5 py-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-800">
                បន្ទប់ដែលអ្នកបានជ្រើស៖ <strong>{{ $selectedRoom->full_label }}</strong> (${{ number_format((float) $selectedRoom->rent_price, 2) }}/ខែ)
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('portal.register.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
            @csrf
            @if ($selectedRoom)
                <input type="hidden" name="room_id" value="{{ $selectedRoom->id }}">
            @endif

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">ឈ្មោះពេញ (Full Name) *</label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="ឧ. សុខ ដារ៉ា"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">លេខទូរស័ព្ទ (Phone) *</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="012 345 678"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">លេខអត្តសញ្ញាណប័ណ្ណ/Passport *</label>
                    <input type="text" name="national_id" value="{{ old('national_id') }}" required placeholder="010123456"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
            </div>

            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200">
                <label class="block text-xs font-bold text-amber-900 mb-1">Upload រូបភាពអត្តសញ្ញាណប័ណ្ណ (National ID Card) *</label>
                <p class="text-[11px] text-amber-700 mb-2">ចាំបាច់! ថតឱ្យច្បាស់ (JPG / PNG / WEBP, អតិបរមា 5MB)</p>
                <input type="file" name="id_card_image" accept="image/*" required
                       class="w-full text-xs text-slate-700 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-amber-600 file:text-white file:font-semibold hover:file:bg-amber-700">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">អ៊ីមែល (ស្រេចចិត្ត)</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">ទំនាក់ទំនងបន្ទាន់</label>
                    <input type="text" name="emergency_contact" value="{{ old('emergency_contact') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">អាសយដ្ឋានបច្ចុប្បន្ន</label>
                <input type="text" name="address" value="{{ old('address') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">ពាក្យសម្ងាត់ (≥ 6 តួ) *</label>
                    <input type="password" name="password" minlength="6" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">បញ្ជាក់ពាក្យសម្ងាត់ *</label>
                    <input type="password" name="password_confirmation" minlength="6" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow transition">
                ចុះឈ្មោះ &amp; បន្តទៅកក់បន្ទប់
            </button>
        </form>

        <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between">
            <a href="{{ route('public.browse') }}" class="hover:text-indigo-600">← មើលបន្ទប់ទំនេរ</a>
            <a href="{{ route('portal.login') }}" class="text-indigo-600 font-medium hover:underline">មានគណនីហើយ? Login</a>
        </div>
    </div>
</body>
</html>

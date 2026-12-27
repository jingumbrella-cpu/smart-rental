<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>ចូលប្រើ Tenant Portal — Smart Rental</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Kantumruy Pro', system-ui, sans-serif; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-900 via-indigo-800 to-slate-900 flex items-center justify-center p-4">
    <div class="w-full max-w-sm bg-white rounded-2xl shadow-2xl p-6">
        <div class="text-center mb-6">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-bold text-xl shadow-lg mb-3">
                SR
            </div>
            <h1 class="text-lg font-bold text-slate-800">Tenant Web Portal</h1>
            <p class="text-xs text-slate-500 mt-1">សម្រាប់អ្នកជួលមើលវិក្កយបត្រ បង់ KHQR &amp; រាយការណ៍ជួសជុល</p>
        </div>

        @if (session('success'))
            <div class="mb-4 px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('portal.login.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">លេខទូរស័ព្ទ (Phone)</label>
                <input type="text" name="phone" value="{{ old('phone') }}" placeholder="012 333 101" required autofocus
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">ពាក្យសម្ងាត់ (Password)</label>
                <input type="password" name="password" placeholder="លំនាំដើម = លេខទូរស័ព្ទដកដកឃ្លា" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600">
                ចងចាំខ្ញុំលើទូរស័ព្ទនេះ
            </label>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow transition">
                ចូលប្រើប្រាស់ (Sign In)
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-100 text-[11px] text-slate-500 space-y-1.5 text-center">
            <div>មិនទាន់មានគណនី? <a href="{{ route('portal.register') }}" class="text-indigo-600 font-semibold hover:underline">ចុះឈ្មោះអ្នកជួលថ្មី</a></div>
            <div><a href="{{ route('public.browse') }}" class="text-emerald-600 font-medium hover:underline">🏠 មើលបន្ទប់ទំនេរ (Public)</a> • <a href="{{ route('login') }}" class="text-slate-600 hover:underline">Admin / Staff</a></div>
            <div>អ្នកជួលគំរូ៖ <code>012 333 101</code> / <code>012333101</code></div>
        </div>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ចូលប្រើប្រព័ន្ធ — {{ config('rental.company.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Kantumruy Pro', system-ui, sans-serif; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8">
        <div class="text-center mb-8">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-bold text-xl shadow-lg mb-4">
                SR
            </div>
            <h1 class="text-xl font-bold text-slate-800">Smart Rental System</h1>
            <p class="text-sm text-slate-500 mt-1">ប្រព័ន្ធគ្រប់គ្រងអគារបន្ទប់ជួល និងវិក្កយបត្រស្វ័យប្រវត្តិ</p>
        </div>

        @if (session('success'))
            <div class="mb-4 px-4 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 px-4 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.store') }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">អ៊ីមែល (Email)</label>
                <input id="email" type="email" name="email" value="{{ old('email', 'admin@smartrental.local') }}" required autofocus
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">ពាក្យសម្ងាត់ (Password)</label>
                <input id="password" type="password" name="password" required
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    ចងចាំខ្ញុំ (Remember me)
                </label>
            </div>

            <button type="submit"
                    class="w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow transition">
                ចូលប្រើប្រាស់ (Sign In)
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-xs text-slate-500 space-y-1">
            <div class="font-medium text-slate-600">គណនីសាកល្បង (Default Seeded):</div>
            <div>Admin: <code>admin@smartrental.local</code> / <code>password</code></div>
            <div>Staff: <code>staff@smartrental.local</code> / <code>password</code></div>
            <div class="pt-2 flex items-center justify-between text-[11px]">
                <a href="{{ route('public.browse') }}" class="text-emerald-600 font-medium hover:underline">🏠 មើលបន្ទប់ទំនេរ (Public)</a>
                <a href="{{ route('portal.login') }}" class="text-indigo-600 font-medium hover:underline">Tenant Portal →</a>
            </div>
        </div>
    </div>
</body>
</html>

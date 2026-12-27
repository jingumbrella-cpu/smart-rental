<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>@yield('title', 'Tenant Portal') — Smart Rental</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: 'Kantumruy Pro', system-ui, -apple-system, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen pb-20">
    <!-- Sticky App Header -->
    <header class="sticky top-0 z-30 bg-indigo-600 text-white shadow-sm">
        <div class="max-w-lg mx-auto px-4 h-14 flex items-center justify-between">
            <a href="{{ route('portal.home') }}" class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center font-bold text-sm">SR</div>
                <div class="leading-tight">
                    <div class="text-sm font-semibold">@yield('header', 'Tenant Portal')</div>
                    <div class="text-[10px] text-indigo-100">{{ auth('tenant')->user()?->full_name }}</div>
                </div>
            </a>
            <form action="{{ route('portal.logout') }}" method="POST">
                @csrf
                <button type="submit" class="text-xs px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 transition">ចេញ</button>
            </form>
        </div>
    </header>

    <!-- Main Mobile Container -->
    <main class="max-w-lg mx-auto px-4 py-4 space-y-4">
        @if (session('success'))
            <div class="px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs leading-relaxed">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs leading-relaxed">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Fixed Mobile Bottom Navigation Bar -->
    <nav class="fixed bottom-0 inset-x-0 z-30 bg-white border-t border-slate-200 shadow-lg">
        <div class="max-w-lg mx-auto grid grid-cols-5 h-16">
            @php
                $tabs = [
                    ['route' => 'portal.home', 'match' => 'portal.home', 'label' => 'ដើម', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6'],
                    ['route' => 'portal.invoices', 'match' => 'portal.invoices*', 'label' => 'វិក្កយបត្រ', 'icon' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'],
                    ['route' => 'portal.contracts', 'match' => 'portal.contracts*', 'label' => 'កុងត្រា', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['route' => 'portal.tickets', 'match' => 'portal.tickets*', 'label' => 'ជួសជុល', 'icon' => 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085'],
                    ['route' => 'portal.profile', 'match' => 'portal.profile*', 'label' => 'គណនី', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                ];
            @endphp
            @foreach ($tabs as $tab)
                @php $active = request()->routeIs($tab['match']); @endphp
                <a href="{{ route($tab['route']) }}"
                   class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-medium transition {{ $active ? 'text-indigo-600' : 'text-slate-500 hover:text-indigo-600' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['icon'] }}" />
                    </svg>
                    <span>{{ $tab['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
</body>
</html>

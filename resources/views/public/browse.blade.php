<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <title>បន្ទប់ទំនេរសម្រាប់ជួល — {{ config('rental.company.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Kantumruy Pro', system-ui, sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    <!-- Public Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-20">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('public.browse') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-sm shadow">SR</div>
                <div class="leading-tight">
                    <div class="font-bold text-sm text-slate-800">{{ config('rental.company.name') }}</div>
                    <div class="text-[11px] text-slate-500">បន្ទប់ជួល &amp; ខុនដូទំនេរ</div>
                </div>
            </a>

            <div class="flex items-center gap-2 text-xs font-medium">
                @if (auth('tenant')->check())
                    <a href="{{ route('portal.home') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">My Portal</a>
                @else
                    <a href="{{ route('portal.login') }}" class="px-3 py-2 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-700">ចូលប្រើ</a>
                    <a href="{{ route('portal.register') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm">ចុះឈ្មោះ</a>
                @endif
            </div>
        </div>
    </header>

    <!-- Hero -->
    <section class="bg-gradient-to-br from-indigo-900 via-indigo-800 to-slate-900 text-white py-10 px-4">
        <div class="max-w-6xl mx-auto flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <span class="inline-block text-xs px-3 py-1 rounded-full bg-white/15 text-indigo-100 font-medium mb-3">
                    បច្ចុប្បន្នមានបន្ទប់ទំនេរ {{ $availableCount }} បន្ទប់
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold leading-snug">ស្វែងរក &amp; កក់បន្ទប់ជួល / ខុនដូ</h1>
                <p class="text-sm text-indigo-100 mt-1">ចុះឈ្មោះជាសមាជិក (Upload អត្តសញ្ញាណប័ណ្ណ) ដើម្បីកក់បន្ទប់ភ្លាមៗ និងបង់ប្រាក់តាម KHQR!</p>
            </div>
            <div class="text-xs bg-white/10 border border-white/20 rounded-xl px-4 py-3 text-indigo-100">
                📞 ទំនាក់ទំនង: <strong class="text-white">{{ config('rental.company.phone') }}</strong><br>
                📍 {{ config('rental.company.address') }}
            </div>
        </div>
    </section>

    <!-- Filters & Rooms -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 py-7">
        <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm mb-6 grid grid-cols-2 md:grid-cols-5 gap-3">
            <select name="building_id" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                <option value="">អគារទាំងអស់</option>
                @foreach ($buildings as $b)
                    <option value="{{ $b->id }}" @selected(request('building_id') == $b->id)>{{ $b->code }} — {{ $b->name }}</option>
                @endforeach
            </select>
            <input type="number" name="floor" min="1" value="{{ request('floor') }}" placeholder="ជាន់..." class="px-3 py-2 rounded-xl border border-slate-300 text-sm">
            <select name="room_type" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                <option value="">ប្រភេទទាំងអស់</option>
                @foreach ($roomTypes as $type)
                    <option value="{{ $type }}" @selected(request('room_type') === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <input type="number" name="max_price" min="0" value="{{ request('max_price') }}" placeholder="តម្លៃអតិបរមា ($)" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium">ស្វែងរក</button>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($rooms as $room)
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between hover:border-indigo-300 transition">
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700">Available</span>
                                <h2 class="text-xl font-bold text-slate-800 mt-2">បន្ទប់ {{ $room->full_label }}</h2>
                                <p class="text-xs text-slate-500">{{ $room->building?->name }}</p>
                            </div>
                            <div class="text-right">
                                <div class="text-xl font-bold text-indigo-600">${{ number_format((float) $room->rent_price, 0) }}</div>
                                <div class="text-[11px] text-slate-400">ក្នុង ១ ខែ</div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-2 gap-2 text-xs text-slate-600">
                            <div>🏢 ជាន់ទី <strong>{{ $room->floor }}</strong></div>
                            <div>🛋️ <strong>{{ $room->room_type }}</strong></div>
                            <div>📐 ទំហំ: <strong>{{ $room->area_sqm ? $room->area_sqm . ' m²' : '—' }}</strong></div>
                            <div>⚡ ភ្លើង: <strong>${{ number_format((float) ($room->building?->default_electricity_rate ?? 0), 2) }}</strong></div>
                        </div>

                        @if ($room->description)
                            <p class="mt-3 text-xs text-slate-500">{{ $room->description }}</p>
                        @endif
                    </div>

                    <div class="px-5 pb-5">
                        @if (auth('tenant')->check())
                            <a href="{{ route('portal.rooms', ['room_id' => $room->id]) }}"
                               class="block w-full text-center py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                                កក់បន្ទប់នេះ
                            </a>
                        @else
                            <a href="{{ route('portal.register', ['room_id' => $room->id]) }}"
                               class="block w-full text-center py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                                ចុះឈ្មោះ &amp; កក់បន្ទប់នេះ
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-12 text-center text-slate-400 text-sm">
                    មិនមានបន្ទប់ទំនេរត្រូវនឹងលក្ខខណ្ឌស្វែងរកទេ។
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $rooms->links() }}</div>
    </main>

    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        © {{ now()->format('Y') }} {{ config('rental.company.name') }} •
        <a href="{{ route('login') }}" class="hover:text-indigo-600">Admin / Staff Login</a>
    </footer>
</body>
</html>

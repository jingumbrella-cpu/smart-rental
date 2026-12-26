@extends('layouts.app')

@section('title', 'បន្ទប់ (Rooms)')
@section('header', 'គ្រប់គ្រងបន្ទប់ (Rooms)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <select name="building_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                <option value="">អគារទាំងអស់</option>
                @foreach ($buildings as $b)
                    <option value="{{ $b->id }}" @selected(request('building_id') == $b->id)>{{ $b->code }} — {{ $b->name }}</option>
                @endforeach
            </select>
            <select name="status" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                <option value="">ស្ថានភាពទាំងអស់</option>
                <option value="available" @selected(request('status') === 'available')>ទំនេរ (Available)</option>
                <option value="occupied" @selected(request('status') === 'occupied')>មានអ្នកជួល (Occupied)</option>
                <option value="maintenance" @selected(request('status') === 'maintenance')>ជួសជុល (Maintenance)</option>
            </select>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="លេខបន្ទប់..." class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm w-36">
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm">ស្វែងរក</button>
        </form>

        <a href="{{ route('rooms.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium shadow-sm">+ បន្ថែមបន្ទប់</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">បន្ទប់</th>
                        <th class="px-5 py-3">ជាន់</th>
                        <th class="px-5 py-3">ប្រភេទ</th>
                        <th class="px-5 py-3 text-right">តម្លៃជួល/ខែ</th>
                        <th class="px-5 py-3">ស្ថានភាព</th>
                        <th class="px-5 py-3">អ្នកជួលបច្ចុប្បន្ន</th>
                        <th class="px-5 py-3 text-right">សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rooms as $room)
                        @php
                            $badge = match($room->status) {
                                'occupied' => 'bg-emerald-50 text-emerald-700',
                                'maintenance' => 'bg-amber-50 text-amber-700',
                                default => 'bg-sky-50 text-sky-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-semibold text-slate-800">{{ $room->full_label }}</td>
                            <td class="px-5 py-3">ជាន់ទី {{ $room->floor }}</td>
                            <td class="px-5 py-3">{{ $room->room_type }}</td>
                            <td class="px-5 py-3 text-right font-medium">${{ number_format($room->rent_price, 2) }}</td>
                            <td class="px-5 py-3">
                                <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $badge }}">{{ $room->status }}</span>
                            </td>
                            <td class="px-5 py-3">
                                @if ($room->activeContract?->tenant)
                                    <a href="{{ route('tenants.show', $room->activeContract->tenant) }}" class="text-indigo-600 hover:underline">
                                        {{ $room->activeContract->tenant->full_name }}
                                    </a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('rooms.edit', $room) }}" class="text-xs px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50">កែប្រែ</a>
                                <form action="{{ route('rooms.destroy', $room) }}" method="POST" class="inline" onsubmit="return confirm('លុបបន្ទប់នេះ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs px-2.5 py-1 rounded border border-rose-200 text-rose-600 hover:bg-rose-50">លុប</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">គ្មានបន្ទប់ទេ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $rooms->links() }}</div>
@endsection

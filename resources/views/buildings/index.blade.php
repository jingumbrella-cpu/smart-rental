@extends('layouts.app')

@section('title', 'អគារ (Buildings)')
@section('header', 'គ្រប់គ្រងអគារ (Buildings)')

@section('content')
    <div class="flex items-center justify-between mb-5">
        <p class="text-sm text-slate-500">បញ្ជីអគារ និងអត្រាថ្លៃទឹកភ្លើងលំនាំដើម។</p>
        <a href="{{ route('buildings.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium shadow-sm transition">+ បន្ថែមអគារ</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse ($buildings as $building)
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-xs font-bold px-2 py-0.5 rounded bg-indigo-50 text-indigo-700">CODE: {{ $building->code }}</span>
                            <h2 class="mt-2 text-lg font-semibold text-slate-800">{{ $building->name }}</h2>
                            <p class="text-xs text-slate-500 mt-1">{{ $building->address ?: '—' }}</p>
                        </div>
                        <span class="text-xs text-slate-500">{{ $building->floors }} ជាន់</span>
                    </div>

                    <div class="mt-4 grid grid-cols-3 gap-2 text-center bg-slate-50 rounded-lg p-3 text-xs">
                        <div>
                            <div class="text-base font-bold text-slate-800">{{ $building->rooms_count }}</div>
                            <div class="text-slate-500">សរុប</div>
                        </div>
                        <div>
                            <div class="text-base font-bold text-emerald-600">{{ $building->occupied_rooms_count }}</div>
                            <div class="text-slate-500">មានអ្នកជួល</div>
                        </div>
                        <div>
                            <div class="text-base font-bold text-sky-600">{{ $building->available_rooms_count }}</div>
                            <div class="text-slate-500">ទំនេរ</div>
                        </div>
                    </div>

                    <div class="mt-3 text-xs text-slate-600 flex flex-wrap gap-3">
                        <span>ភ្លើង: <strong>${{ number_format($building->default_electricity_rate, 2) }}/kWh</strong> ({{ $building->electricity_rate_type }})</span>
                        <span>ទឹក: <strong>${{ number_format($building->default_water_rate, 2) }}/m³</strong> ({{ $building->water_rate_type }})</span>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-sm">
                    <a href="{{ route('rooms.index', ['building_id' => $building->id]) }}" class="text-indigo-600 hover:underline font-medium">មើលបន្ទប់ →</a>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('buildings.edit', $building) }}" class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-medium">កែប្រែ</a>
                        <form action="{{ route('buildings.destroy', $building) }}" method="POST" onsubmit="return confirm('តើអ្នកពិតជាចង់លុបអគារនេះមែនទេ?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-medium">លុប</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-400">មិនទាន់មានអគារទេ។</div>
        @endforelse
    </div>

    <div class="mt-5">{{ $buildings->links() }}</div>
@endsection

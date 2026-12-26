@extends('layouts.app')

@section('title', $room->exists ? 'កែប្រែបន្ទប់' : 'បន្ថែមបន្ទប់ថ្មី')
@section('header', $room->exists ? 'កែប្រែបន្ទប់' : 'បន្ថែមបន្ទប់ថ្មី')

@section('content')
    <div class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <form action="{{ $room->exists ? route('rooms.update', $room) : route('rooms.store') }}" method="POST" class="space-y-4">
            @csrf
            @if ($room->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">អគារ *</label>
                    <select name="building_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        @foreach ($buildings as $b)
                            <option value="{{ $b->id }}" @selected(old('building_id', $room->building_id) == $b->id)>{{ $b->code }} — {{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">លេខបន្ទប់ *</label>
                    <input type="text" name="room_number" value="{{ old('room_number', $room->room_number) }}" required placeholder="101" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ជាន់ *</label>
                    <input type="number" name="floor" min="1" value="{{ old('floor', $room->floor ?? 1) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ប្រភេទ *</label>
                    <input type="text" name="room_type" value="{{ old('room_type', $room->room_type ?? 'Standard') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ទំហំ (m²)</label>
                    <input type="number" step="0.01" name="area_sqm" value="{{ old('area_sqm', $room->area_sqm) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">តម្លៃជួល/ខែ ($) *</label>
                    <input type="number" step="0.01" name="rent_price" value="{{ old('rent_price', $room->rent_price) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ស្ថានភាព *</label>
                    <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        <option value="available" @selected(old('status', $room->status) === 'available')>Available (ទំនេរ)</option>
                        <option value="occupied" @selected(old('status', $room->status) === 'occupied')>Occupied (មានអ្នកជួល)</option>
                        <option value="maintenance" @selected(old('status', $room->status) === 'maintenance')>Maintenance (ជួសជុល)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ព័ត៌មានបន្ថែម</label>
                <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">{{ old('description', $room->description) }}</textarea>
            </div>

            <div class="pt-3 flex items-center gap-3">
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">រក្សាទុក</button>
                <a href="{{ route('rooms.index') }}" class="px-5 py-2 rounded-lg border border-slate-200 text-sm text-slate-600 hover:bg-slate-50">បោះបង់</a>
            </div>
        </form>
    </div>
@endsection

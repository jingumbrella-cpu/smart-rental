@extends('layouts.portal')

@section('title', 'បន្ទប់ទំនេរ & កក់បន្ទប់')
@section('header', 'ស្វែងរក & កក់បន្ទប់ទំនេរ')

@section('content')
    <div class="flex items-center justify-between">
        <span class="text-xs font-semibold text-slate-600">បន្ទប់ទំនេរ ({{ $rooms->count() }})</span>
        <a href="{{ route('portal.bookings') }}" class="text-xs font-semibold text-indigo-600 hover:underline">សំណើកក់របស់ខ្ញុំ →</a>
    </div>

    <!-- Filter -->
    <form method="GET" class="grid grid-cols-3 gap-2">
        <select name="building_id" class="px-2.5 py-2 rounded-xl border border-slate-300 bg-white text-xs">
            <option value="">អគារទាំងអស់</option>
            @foreach ($buildings as $b)
                <option value="{{ $b->id }}" @selected(request('building_id') == $b->id)>{{ $b->code }}</option>
            @endforeach
        </select>
        <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="តម្លៃអតិបរមា ($)"
               class="px-2.5 py-2 rounded-xl border border-slate-300 bg-white text-xs">
        <button type="submit" class="py-2 rounded-xl bg-slate-800 text-white text-xs font-medium">ច្រោះ</button>
    </form>

    @if (! $tenant->id_card_image_path)
        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
            ⚠️ អ្នកត្រូវ <a href="{{ route('portal.profile') }}" class="underline font-bold">Upload អត្តសញ្ញាណប័ណ្ណ</a> ជាមុនសិន ទើបអាចកក់បន្ទប់បាន។
        </div>
    @endif

    @if ($selectedRoom)
        <!-- Selected Room Booking Form -->
        <div class="bg-white rounded-2xl border-2 border-indigo-400 p-4 shadow-md space-y-3">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-[11px] font-semibold text-indigo-600">កំពុងកក់បន្ទប់</div>
                    <h2 class="text-base font-bold text-slate-800">បន្ទប់ {{ $selectedRoom->full_label }} — ${{ number_format((float) $selectedRoom->rent_price, 2) }}/ខែ</h2>
                    <div class="text-[11px] text-slate-500">{{ $selectedRoom->building?->name }} • ជាន់ទី {{ $selectedRoom->floor }} • {{ $selectedRoom->room_type }}</div>
                </div>
                <a href="{{ route('portal.rooms') }}" class="text-xs text-slate-400 hover:text-slate-600">✕</a>
            </div>

            <form action="{{ route('portal.bookings.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-slate-100">
                @csrf
                <input type="hidden" name="room_id" value="{{ $selectedRoom->id }}">

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] text-slate-600 mb-1">ថ្ងៃចូលស្នាក់នៅ *</label>
                        <input type="date" name="move_in_date" value="{{ old('move_in_date', now()->addDays(3)->toDateString()) }}" min="{{ now()->toDateString() }}" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-600 mb-1">រយៈពេលជួល (ខែ) *</label>
                        <input type="number" name="duration_months" min="1" max="36" value="{{ old('duration_months', 6) }}" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] text-slate-600 mb-1">ប្រាក់កក់ (Deposit $)</label>
                    <input type="number" step="0.01" name="deposit_amount" value="{{ old('deposit_amount', $selectedRoom->rent_price) }}"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                </div>

                @if (file_exists(public_path(config('rental.khqr.image_path'))))
                    <div class="text-center bg-slate-50 rounded-xl p-2.5 border border-slate-200">
                        <div class="text-[11px] font-semibold text-slate-700 mb-1">KHQR សម្រាប់ប្រាក់កក់ (ស្រេចចិត្ត)</div>
                        <img src="{{ asset(config('rental.khqr.image_path')) }}" alt="KHQR" class="mx-auto w-32 rounded border border-slate-200">
                    </div>
                @endif

                <div>
                    <label class="block text-[11px] text-slate-600 mb-1">រូបភាព Slip ប្រាក់កក់ (ស្រេចចិត្ត)</label>
                    <input type="file" name="slip" accept="image/*" class="w-full text-xs text-slate-600">
                </div>

                <textarea name="notes" rows="2" placeholder="កំណត់ចំណាំ (ស្រេចចិត្ត)..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs"></textarea>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow">
                    បញ្ជូនសំណើកក់បន្ទប់
                </button>
            </form>
        </div>
    @endif

    <!-- Available Rooms List -->
    <div class="space-y-3">
        @forelse ($rooms as $room)
            @php $alreadyPending = in_array($room->id, $pendingRoomIds, true); @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">Available</span>
                        <h3 class="text-base font-bold text-slate-800 mt-1">បន្ទប់ {{ $room->full_label }}</h3>
                        <div class="text-[11px] text-slate-500">{{ $room->building?->name }} • ជាន់ {{ $room->floor }} • {{ $room->room_type }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-lg font-bold text-indigo-600">${{ number_format((float) $room->rent_price, 0) }}</div>
                        <div class="text-[10px] text-slate-400">/ ខែ</div>
                    </div>
                </div>
                <div class="mt-3">
                    @if ($alreadyPending)
                        <span class="block w-full text-center py-2 rounded-xl bg-amber-50 text-amber-700 text-xs font-semibold border border-amber-200">
                            កំពុងរង់ចាំអនុម័ត (Pending)
                        </span>
                    @else
                        <a href="{{ route('portal.rooms', ['room_id' => $room->id]) }}"
                           class="block w-full text-center py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                            កក់បន្ទប់នេះ (Book Now)
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-400">
                មិនមានបន្ទប់ទំនេរទេ។
            </div>
        @endforelse
    </div>
@endsection

@extends('layouts.app')

@section('title', 'សំណើជួសជុល (Maintenance Tickets)')
@section('header', 'គ្រប់គ្រងសំណើជួសជុល (Maintenance Tickets)')

@section('content')
    <div class="flex flex-wrap gap-2 mb-5">
        @foreach (['' => 'ទាំងអស់', 'open' => 'បើកថ្មី (Open)', 'in_progress' => 'កំពុងធ្វើ', 'resolved' => 'រួចរាល់'] as $val => $label)
            <a href="{{ route('tickets.index', $val ? ['status' => $val] : []) }}"
               class="px-3.5 py-2 rounded-lg text-sm font-medium border transition {{ request('status', '') === $val ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="space-y-4">
        @forelse ($tickets as $ticket)
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex-1 min-w-[240px]">
                        <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                            <span class="font-semibold text-slate-700">{{ $ticket->ticket_no }}</span>
                            <span>•</span>
                            <span>បន្ទប់ {{ $ticket->room->full_label }}</span>
                            @if ($ticket->tenant)
                                <span>•</span>
                                <span>{{ $ticket->tenant->full_name }}</span>
                            @endif
                        </div>
                        <h3 class="font-semibold text-slate-800">{{ $ticket->title }}</h3>
                        <p class="text-sm text-slate-600 mt-1">{{ $ticket->description }}</p>
                        @if ($ticket->image_path)
                            <a href="{{ asset('storage/' . $ticket->image_path) }}" target="_blank" class="inline-block mt-2 text-xs text-indigo-600 hover:underline">មើលរូបភាពភ្ជាប់ →</a>
                        @endif
                    </div>

                    <form action="{{ route('tickets.update', $ticket) }}" method="POST" class="flex flex-wrap items-end gap-2">
                        @csrf @method('PUT')
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Priority</label>
                            <select name="priority" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                                <option value="low" @selected($ticket->priority === 'low')>Low</option>
                                <option value="medium" @selected($ticket->priority === 'medium')>Medium</option>
                                <option value="high" @selected($ticket->priority === 'high')>High</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Status</label>
                            <select name="status" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                                <option value="open" @selected($ticket->status === 'open')>Open</option>
                                <option value="in_progress" @selected($ticket->status === 'in_progress')>In Progress</option>
                                <option value="resolved" @selected($ticket->status === 'resolved')>Resolved</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">កំណត់ចំណាំ</label>
                            <input type="text" name="admin_notes" value="{{ $ticket->admin_notes }}" placeholder="ចំណាំ..." class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs w-40">
                        </div>
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium">រក្សាទុក</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-400">គ្មានសំណើជួសជុលទេ។</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $tickets->links() }}</div>
@endsection

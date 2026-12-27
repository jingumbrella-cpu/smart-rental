@extends('layouts.portal')

@section('title', 'សំណើជួសជុល')
@section('header', 'រាយការណ៍ &amp; តាមដានជួសជុល')

@section('content')
    @if ($tenant->activeContracts->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800 mb-3">🛠️ ផ្ញើសំណើជួសជុលថ្មី</h2>
            <form action="{{ route('portal.tickets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] text-slate-600 mb-1">បន្ទប់ *</label>
                        <select name="room_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                            @foreach ($tenant->activeContracts as $ac)
                                <option value="{{ $ac->room_id }}">{{ $ac->room?->full_label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-600 mb-1">ប្រភេទ *</label>
                        <select name="category" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                            <option value="ac">ម៉ាស៊ីនត្រជាក់ (AC)</option>
                            <option value="plumbing">ទឹក / បន្ទប់ទឹក</option>
                            <option value="electrical">អគ្គិសនី</option>
                            <option value="furniture">សម្ភារៈ</option>
                            <option value="other">ផ្សេងៗ</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] text-slate-600 mb-1">ចំណងជើងបញ្ហា *</label>
                    <input type="text" name="title" required placeholder="ឧ. ម៉ាស៊ីនត្រជាក់មិនត្រជាក់"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                </div>

                <div>
                    <label class="block text-[11px] text-slate-600 mb-1">ពិពណ៌នាលម្អិត *</label>
                    <textarea name="description" rows="2" required placeholder="សូមពិពណ៌នាបញ្ហា..."
                              class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-2.5 items-end">
                    <div>
                        <label class="block text-[11px] text-slate-600 mb-1">អាទិភាព</label>
                        <select name="priority" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High (បន្ទាន់)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-600 mb-1">រូបភាព (ស្រេចចិត្ត)</label>
                        <input type="file" name="image" accept="image/*" class="w-full text-[10px] text-slate-500">
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow">
                    ផ្ញើសំណើជួសជុល
                </button>
            </form>
        </div>
    @endif

    <div class="space-y-2.5">
        <h3 class="text-xs font-bold text-slate-500 px-1">ប្រវត្តិសំណើរបស់ខ្ញុំ</h3>
        @forelse ($tickets as $t)
            @php
                $badge = match($t->status) {
                    'resolved' => 'bg-emerald-50 text-emerald-700',
                    'in_progress' => 'bg-sky-50 text-sky-700',
                    default => 'bg-amber-50 text-amber-700',
                };
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-[11px] text-slate-500">{{ $t->ticket_no }} • បន្ទប់ {{ $t->room?->full_label }}</div>
                        <div class="text-sm font-bold text-slate-800 mt-0.5">{{ $t->title }}</div>
                        <div class="text-xs text-slate-600 mt-1">{{ $t->description }}</div>
                        @if ($t->admin_notes)
                            <div class="mt-2 text-[11px] bg-indigo-50 text-indigo-800 rounded-lg px-2.5 py-1.5">
                                Admin: {{ $t->admin_notes }}
                            </div>
                        @endif
                    </div>
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold uppercase shrink-0 {{ $badge }}">{{ $t->status }}</span>
                </div>
                @if ($t->image_path)
                    <a href="{{ asset('storage/' . $t->image_path) }}" target="_blank" class="inline-block mt-2 text-[11px] text-indigo-600 hover:underline">មើលរូបភាព →</a>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-400">
                គ្មានសំណើជួសជុលទេ។
            </div>
        @endforelse
    </div>

    <div>{{ $tickets->links() }}</div>
@endsection

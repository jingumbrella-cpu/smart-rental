@extends('layouts.app')

@section('title', 'អ្នកជួល (Tenants)')
@section('header', 'គ្រប់គ្រងអ្នកជួល (Tenants)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="ឈ្មោះ, ទូរស័ព្ទ, អត្តសញ្ញាណ..." class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm w-56">
            <select name="telegram" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                <option value="">Telegram ទាំងអស់</option>
                <option value="linked" @selected(request('telegram') === 'linked')>បានភ្ជាប់ (Linked)</option>
                <option value="unlinked" @selected(request('telegram') === 'unlinked')>មិនទាន់ភ្ជាប់</option>
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm">ស្វែងរក</button>
        </form>
        <a href="{{ route('tenants.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium shadow-sm">+ បន្ថែមអ្នកជួល</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">ឈ្មោះពេញ</th>
                        <th class="px-5 py-3">ទូរស័ព្ទ</th>
                        <th class="px-5 py-3">បន្ទប់បច្ចុប្បន្ន</th>
                        <th class="px-5 py-3">Telegram</th>
                        <th class="px-5 py-3 text-right">សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tenants as $tenant)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">
                                <a href="{{ route('tenants.show', $tenant) }}" class="hover:text-indigo-600">{{ $tenant->full_name }}</a>
                            </td>
                            <td class="px-5 py-3">{{ $tenant->phone }}</td>
                            <td class="px-5 py-3">
                                @if ($tenant->activeContracts->isNotEmpty())
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($tenant->activeContracts as $ac)
                                            <span class="text-xs px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-medium">{{ $ac->room?->full_label }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if ($tenant->isTelegramLinked())
                                    <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-medium">Linked</span>
                                @else
                                    <span class="text-xs px-2.5 py-1 rounded-full bg-slate-100 text-slate-600">Not linked</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('tenants.show', $tenant) }}" class="text-xs px-2.5 py-1 rounded border border-indigo-200 text-indigo-600 hover:bg-indigo-50">មើល/QR</a>
                                <a href="{{ route('tenants.edit', $tenant) }}" class="text-xs px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50">កែប្រែ</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">គ្មានអ្នកជួលទេ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $tenants->links() }}</div>
@endsection

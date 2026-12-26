@extends('layouts.app')

@section('title', 'អ្នកប្រើប្រាស់ & តួនាទី (Users & Roles)')
@section('header', 'គ្រប់គ្រងអ្នកប្រើប្រាស់ & តួនាទី (Users & RBAC)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="ឈ្មោះ, អ៊ីមែល, ទូរស័ព្ទ..."
                   class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm w-56">
            <select name="role" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                <option value="">តួនាទីទាំងអស់</option>
                <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                <option value="staff" @selected(request('role') === 'staff')>Staff</option>
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm">ស្វែងរក</button>
        </form>

        <a href="{{ route('users.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium shadow-sm">
            + បន្ថែមអ្នកប្រើប្រាស់ / បុគ្គលិក
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">ឈ្មោះ</th>
                        <th class="px-5 py-3">អ៊ីមែល</th>
                        <th class="px-5 py-3">ទូរស័ព្ទ</th>
                        <th class="px-5 py-3">តួនាទី (Role)</th>
                        <th class="px-5 py-3">ស្ថានភាព</th>
                        <th class="px-5 py-3 text-right">សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">
                                {{ $u->name }}
                                @if ($u->id === auth()->id())
                                    <span class="text-[11px] ml-1 text-indigo-600">(អ្នក)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">{{ $u->email }}</td>
                            <td class="px-5 py-3">{{ $u->phone ?: '—' }}</td>
                            <td class="px-5 py-3">
                                <span class="text-xs px-2.5 py-1 rounded-full font-semibold uppercase {{ $u->role === 'admin' ? 'bg-indigo-50 text-indigo-700' : 'bg-sky-50 text-sky-700' }}">
                                    {{ $u->role }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $u->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $u->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('users.edit', $u) }}" class="text-xs px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50">កែប្រែ / Reset</a>
                                @if ($u->id !== auth()->id())
                                    <form action="{{ route('users.toggle-status', $u) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs px-2.5 py-1 rounded border {{ $u->is_active ? 'border-rose-200 text-rose-600 hover:bg-rose-50' : 'border-emerald-200 text-emerald-600 hover:bg-emerald-50' }}">
                                            {{ $u->is_active ? 'ផ្អាក' : 'បើកវិញ' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">គ្មានអ្នកប្រើប្រាស់ទេ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection

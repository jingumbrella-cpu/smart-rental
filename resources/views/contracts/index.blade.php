@extends('layouts.app')

@section('title', 'កុងត្រាជួល (Contracts)')
@section('header', 'គ្រប់គ្រងកុងត្រាជួល (Contracts)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="លេខកុងត្រា, ឈ្មោះ, បន្ទប់..." class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm w-56">
            <select name="status" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                <option value="">ស្ថានភាពទាំងអស់</option>
                <option value="active" @selected(request('status') === 'active')>Active (កំពុងជួល)</option>
                <option value="expiring" @selected(request('status') === 'expiring')>Expiring Soon (30 ថ្ងៃ)</option>
                <option value="expired" @selected(request('status') === 'expired')>Expired</option>
                <option value="terminated" @selected(request('status') === 'terminated')>Terminated</option>
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm">ស្វែងរក</button>
        </form>
        <a href="{{ route('contracts.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium shadow-sm">+ បង្កើតកុងត្រា</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">លេខកុងត្រា</th>
                        <th class="px-5 py-3">បន្ទប់</th>
                        <th class="px-5 py-3">អ្នកជួល</th>
                        <th class="px-5 py-3">រយៈពេល</th>
                        <th class="px-5 py-3 text-right">ថ្លៃជួល/ខែ</th>
                        <th class="px-5 py-3">ស្ថានភាព</th>
                        <th class="px-5 py-3 text-right">សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($contracts as $c)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $c->contract_no }}</td>
                            <td class="px-5 py-3">{{ $c->room->full_label }}</td>
                            <td class="px-5 py-3">{{ $c->tenant->full_name }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $c->start_date->format('d M Y') }} → {{ $c->end_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-right font-medium">${{ number_format($c->monthly_rent, 2) }}</td>
                            <td class="px-5 py-3">
                                <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $c->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $c->status }}</span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('contracts.show', $c) }}" class="text-xs px-2.5 py-1 rounded border border-indigo-200 text-indigo-600 hover:bg-indigo-50">លម្អិត</a>
                                <a href="{{ route('contracts.edit', $c) }}" class="text-xs px-2.5 py-1 rounded border border-slate-200 hover:bg-slate-50">កែប្រែ</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">គ្មានកុងត្រាទេ។</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $contracts->links() }}</div>
@endsection

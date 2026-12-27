<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $query = Tenant::with(['activeContracts.room.building']);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('telegram')) {
            if ($request->string('telegram') === 'linked') {
                $query->whereNotNull('telegram_chat_id');
            } elseif ($request->string('telegram') === 'unlinked') {
                $query->whereNull('telegram_chat_id');
            }
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        return view('tenants.index', compact('tenants'));
    }

    public function create(): View
    {
        return view('tenants.form', ['tenant' => new Tenant()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $tenant = Tenant::create($data);

        return redirect()->route('tenants.show', $tenant)->with('success', 'បានបន្ថែមអ្នកជួលថ្មី និងបង្កើត Deep-Link Token រួចរាល់។');
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load([
            'contracts.room.building',
            'invoices' => fn ($q) => $q->with('room.building')->orderByDesc('billing_month')->orderByDesc('id')->limit(20),
            'maintenanceTickets' => fn ($q) => $q->with('room.building')->latest()->limit(5),
        ]);

        return view('tenants.show', compact('tenant'));
    }

    public function edit(Tenant $tenant): View
    {
        return view('tenants.form', compact('tenant'));
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $tenant->update($data);

        return redirect()->route('tenants.show', $tenant)->with('success', 'បានកែប្រែព័ត៌មានអ្នកជួលដោយជោគជ័យ។');
    }

    public function regenerateToken(Tenant $tenant): RedirectResponse
    {
        $tenant->regenerateLinkToken();

        return back()->with('success', 'បានបង្កើត Telegram Deep-Link Token ថ្មីរួចរាល់។');
    }

    public function resetPortalPassword(Request $request, Tenant $tenant): RedirectResponse
    {
        $defaultPass = Tenant::normalizePhone($tenant->phone);
        $newPassword = $request->input('new_password') ?: $defaultPass;

        $tenant->update(['password' => $newPassword]);

        return back()->with('success', "បាន Reset Portal Password សម្រាប់ {$tenant->full_name} ទៅជា: {$newPassword}");
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        if ($tenant->contracts()->exists()) {
            return back()->with('error', 'មិនអាចលុបអ្នកជួលនេះបានទេ ព្រោះមានកុងត្រាជួលភ្ជាប់។');
        }

        $tenant->delete();

        return redirect()->route('tenants.index')->with('success', 'បានលុបអ្នកជួលដោយជោគជ័យ។');
    }
}

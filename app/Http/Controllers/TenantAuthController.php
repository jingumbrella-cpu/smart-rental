<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TenantAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('tenant')->check()) {
            return redirect()->route('portal.home');
        }

        return view('portal.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ]);

        $normalized = Tenant::normalizePhone($credentials['phone']);

        $tenant = Tenant::get()->first(
            fn (Tenant $t) => Tenant::normalizePhone($t->phone) === $normalized
        );

        if (! $tenant || ! $tenant->password || ! Hash::check($credentials['password'], $tenant->password)) {
            return back()->withErrors([
                'phone' => 'លេខទូរស័ព្ទ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវទេ។',
            ])->onlyInput('phone');
        }

        Auth::guard('tenant')->login($tenant, $request->boolean('remember'));
        $request->session()->regenerate();
        $tenant->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('portal.home'))
            ->with('success', "សូមស្វាគមន៍ {$tenant->full_name}!");
    }

    /**
     * One-tap Magic Login from Telegram Bot or Admin QR code using existing link_token.
     */
    public function autoLogin(Request $request, string $token): RedirectResponse
    {
        $tenant = Tenant::where('link_token', $token)->first();

        if (! $tenant) {
            return redirect()->route('portal.login')
                ->with('error', 'លីងចូលប្រើប្រព័ន្ធមិនត្រឹមត្រូវ ឬផុតកំណត់ហើយ។ សូម Login ដោយលេខទូរស័ព្ទ។');
        }

        Auth::guard('tenant')->login($tenant, true);
        $request->session()->regenerate();
        $tenant->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('portal.home')
            ->with('success', "បានចូលគណនី {$tenant->full_name} ដោយស្វ័យប្រវត្តិ!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('tenant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login')
            ->with('success', 'អ្នកបានចាកចេញពី Tenant Portal ដោយជោគជ័យ។');
    }
}

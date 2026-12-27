<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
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

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (Auth::guard('tenant')->check()) {
            if ($request->filled('room_id')) {
                return redirect()->route('portal.rooms', ['room_id' => $request->integer('room_id')]);
            }

            return redirect()->route('portal.rooms');
        }

        $selectedRoom = $request->filled('room_id')
            ? Room::with('building')->where('status', 'available')->find($request->integer('room_id'))
            : null;

        return view('portal.register', compact('selectedRoom'));
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'national_id' => ['required', 'string', 'max:50'],
            'id_card_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(6)],
            'room_id' => ['nullable', 'exists:rooms,id'],
        ], [
            'national_id.required' => 'សូមបញ្ចូលលេខអត្តសញ្ញាណប័ណ្ណ ឬលិខិតឆ្លងដែន។',
            'id_card_image.required' => 'សូម Upload រូបភាពអត្តសញ្ញាណប័ណ្ណ (National ID Card) ជាមុនសិន!',
            'id_card_image.image' => 'ឯកសារអត្តសញ្ញាណប័ណ្ណត្រូវតែជារូបភាព (JPG, PNG, WEBP)។',
            'password.confirmed' => 'ពាក្យសម្ងាត់ និងការបញ្ជាក់មិនត្រូវគ្នាទេ។',
        ]);

        // Ensure unique normalized phone number
        $normalized = Tenant::normalizePhone($data['phone']);
        $exists = Tenant::get()->contains(
            fn (Tenant $t) => Tenant::normalizePhone($t->phone) === $normalized
        );

        if ($exists) {
            return back()->withErrors([
                'phone' => 'លេខទូរស័ព្ទនេះបានចុះឈ្មោះរួចហើយ! សូមចូលប្រព័ន្ធ (Login) ជំនួសវិញ។',
            ])->withInput();
        }

        $idCardPath = $request->file('id_card_image')->store('id_cards', 'public');

        $tenant = Tenant::create([
            'full_name' => $data['full_name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'national_id' => $data['national_id'],
            'id_card_image_path' => $idCardPath,
            'emergency_contact' => $data['emergency_contact'] ?? null,
            'address' => $data['address'] ?? null,
            'password' => $data['password'],
            'last_login_at' => now(),
        ]);

        Auth::guard('tenant')->login($tenant, true);
        $request->session()->regenerate();

        $redirectParams = ! empty($data['room_id']) ? ['room_id' => $data['room_id']] : [];

        return redirect()->route('portal.rooms', $redirectParams)
            ->with('success', "ចុះឈ្មោះជោគជ័យ! សូមស្វាគមន៍ {$tenant->full_name} — ឥឡូវអ្នកអាចកក់បន្ទប់បានភ្លាមៗ!");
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

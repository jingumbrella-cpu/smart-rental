<?php

namespace App\Http\Controllers;

use App\Models\Building;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BuildingController extends Controller
{
    public function index(): View
    {
        $buildings = Building::withCount([
            'rooms',
            'rooms as occupied_rooms_count' => fn ($q) => $q->where('status', 'occupied'),
            'rooms as available_rooms_count' => fn ($q) => $q->where('status', 'available'),
        ])->latest()->paginate(12);

        return view('buildings.index', compact('buildings'));
    }

    public function create(): View
    {
        return view('buildings.form', ['building' => new Building()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:buildings,code'],
            'address' => ['nullable', 'string', 'max:255'],
            'floors' => ['required', 'integer', 'min:1', 'max:100'],
            'default_electricity_rate' => ['required', 'numeric', 'min:0'],
            'default_water_rate' => ['required', 'numeric', 'min:0'],
            'electricity_rate_type' => ['required', Rule::in(['flat', 'tiered'])],
            'water_rate_type' => ['required', Rule::in(['flat', 'tiered'])],
            'description' => ['nullable', 'string'],
        ]);

        $data['code'] = strtoupper($data['code']);
        Building::create($data);

        return redirect()->route('buildings.index')->with('success', 'បានបន្ថែមអគារថ្មីដោយជោគជ័យ។');
    }

    public function edit(Building $building): View
    {
        return view('buildings.form', compact('building'));
    }

    public function update(Request $request, Building $building): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', Rule::unique('buildings', 'code')->ignore($building->id)],
            'address' => ['nullable', 'string', 'max:255'],
            'floors' => ['required', 'integer', 'min:1', 'max:100'],
            'default_electricity_rate' => ['required', 'numeric', 'min:0'],
            'default_water_rate' => ['required', 'numeric', 'min:0'],
            'electricity_rate_type' => ['required', Rule::in(['flat', 'tiered'])],
            'water_rate_type' => ['required', Rule::in(['flat', 'tiered'])],
            'description' => ['nullable', 'string'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $building->update($data);

        return redirect()->route('buildings.index')->with('success', 'បានកែប្រែព័ត៌មានអគារដោយជោគជ័យ។');
    }

    public function destroy(Building $building): RedirectResponse
    {
        if ($building->rooms()->exists()) {
            return back()->with('error', 'មិនអាចលុបអគារនេះបានទេ ព្រោះមានបន្ទប់កំពុងប្រើប្រាស់។');
        }

        $building->delete();

        return redirect()->route('buildings.index')->with('success', 'បានលុបអគារដោយជោគជ័យ។');
    }
}

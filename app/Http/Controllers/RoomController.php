<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $query = Room::with(['building', 'activeContract.tenant']);

        if ($request->filled('building_id')) {
            $query->where('building_id', $request->integer('building_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where('room_number', 'like', "%{$search}%");
        }

        $rooms = $query->orderBy('building_id')->orderBy('floor')->orderBy('room_number')->paginate(15)->withQueryString();
        $buildings = Building::orderBy('code')->get();

        return view('rooms.index', compact('rooms', 'buildings'));
    }

    public function create(): View
    {
        $buildings = Building::orderBy('code')->get();

        return view('rooms.form', ['room' => new Room(['status' => 'available', 'floor' => 1]), 'buildings' => $buildings]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'building_id' => ['required', 'exists:buildings,id'],
            'room_number' => [
                'required', 'string', 'max:30',
                Rule::unique('rooms')->where(fn ($q) => $q->where('building_id', $request->integer('building_id'))),
            ],
            'floor' => ['required', 'integer', 'min:1', 'max:100'],
            'room_type' => ['required', 'string', 'max:50'],
            'rent_price' => ['required', 'numeric', 'min:0'],
            'area_sqm' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['available', 'occupied', 'maintenance'])],
            'description' => ['nullable', 'string'],
        ]);

        Room::create($data);

        return redirect()->route('rooms.index')->with('success', 'បានបន្ថែមបន្ទប់ថ្មីដោយជោគជ័យ។');
    }

    public function edit(Room $room): View
    {
        $buildings = Building::orderBy('code')->get();

        return view('rooms.form', compact('room', 'buildings'));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate([
            'building_id' => ['required', 'exists:buildings,id'],
            'room_number' => [
                'required', 'string', 'max:30',
                Rule::unique('rooms')
                    ->where(fn ($q) => $q->where('building_id', $request->integer('building_id')))
                    ->ignore($room->id),
            ],
            'floor' => ['required', 'integer', 'min:1', 'max:100'],
            'room_type' => ['required', 'string', 'max:50'],
            'rent_price' => ['required', 'numeric', 'min:0'],
            'area_sqm' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['available', 'occupied', 'maintenance'])],
            'description' => ['nullable', 'string'],
        ]);

        $room->update($data);

        return redirect()->route('rooms.index')->with('success', 'បានកែប្រែព័ត៌មានបន្ទប់ដោយជោគជ័យ។');
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->contracts()->exists()) {
            return back()->with('error', 'មិនអាចលុបបន្ទប់នេះបានទេ ព្រោះមានកុងត្រាជួលភ្ជាប់។');
        }

        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'បានលុបបន្ទប់ដោយជោគជ័យ។');
    }
}

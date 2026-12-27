<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicRoomController extends Controller
{
    public function index(Request $request): View
    {
        $query = Room::with('building')->where('status', 'available');

        if ($request->filled('building_id')) {
            $query->where('building_id', $request->integer('building_id'));
        }

        if ($request->filled('floor')) {
            $query->where('floor', $request->integer('floor'));
        }

        if ($request->filled('room_type')) {
            $query->where('room_type', $request->string('room_type')->toString());
        }

        if ($request->filled('max_price')) {
            $query->where('rent_price', '<=', (float) $request->input('max_price'));
        }

        $rooms = $query->orderBy('building_id')->orderBy('floor')->orderBy('room_number')->paginate(12)->withQueryString();
        $buildings = Building::orderBy('code')->get();
        $roomTypes = Room::where('status', 'available')->distinct()->orderBy('room_type')->pluck('room_type');
        $availableCount = Room::where('status', 'available')->count();

        return view('public.browse', compact('rooms', 'buildings', 'roomTypes', 'availableCount'));
    }
}

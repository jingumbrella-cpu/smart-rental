<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function index(Request $request): View
    {
        $query = Contract::with(['room.building', 'tenant']);

        if ($request->filled('status')) {
            if ($request->string('status') === 'expiring') {
                $query->expiringSoon(30);
            } else {
                $query->where('status', $request->string('status'));
            }
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('contract_no', 'like', "%{$search}%")
                    ->orWhereHas('tenant', fn ($tq) => $tq->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('room', fn ($rq) => $rq->where('room_number', 'like', "%{$search}%"));
            });
        }

        $contracts = $query->latest()->paginate(15)->withQueryString();

        return view('contracts.index', compact('contracts'));
    }

    public function create(): View
    {
        $rooms = Room::with('building')->where('status', 'available')->orderBy('building_id')->orderBy('room_number')->get();
        $tenants = Tenant::orderBy('full_name')->get();
        $nextNo = sprintf('CTR-%s-%03d', now()->format('Y'), Contract::count() + 1);

        return view('contracts.form', [
            'contract' => new Contract([
                'contract_no' => $nextNo,
                'start_date' => now()->startOfMonth(),
                'end_date' => now()->addYear()->subDay(),
                'billing_day' => 1,
                'extra_service_fee' => 0,
                'status' => 'active',
            ]),
            'rooms' => $rooms,
            'tenants' => $tenants,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'contract_no' => ['required', 'string', 'max:40', 'unique:contracts,contract_no'],
            'room_id' => ['required', 'exists:rooms,id'],
            'tenant_id' => ['required', 'exists:tenants,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'monthly_rent' => ['required', 'numeric', 'min:0'],
            'deposit_amount' => ['required', 'numeric', 'min:0'],
            'extra_service_fee' => ['required', 'numeric', 'min:0'],
            'billing_day' => ['required', 'integer', 'min:1', 'max:28'],
            'notes' => ['nullable', 'string'],
        ]);

        $contract = DB::transaction(function () use ($data) {
            $room = Room::findOrFail($data['room_id']);
            $data['status'] = 'active';
            $contract = Contract::create($data);
            $room->update(['status' => 'occupied']);

            return $contract;
        });

        return redirect()->route('contracts.show', $contract)->with('success', 'បានបង្កើតកុងត្រាជួល និងប្តូរស្ថានភាពបន្ទប់ទៅ Occupied រួចរាល់។');
    }

    public function show(Contract $contract): View
    {
        $contract->load([
            'room.building',
            'tenant',
            'invoices' => fn ($q) => $q->latest()->limit(12),
        ]);

        return view('contracts.show', compact('contract'));
    }

    public function edit(Contract $contract): View
    {
        $rooms = Room::with('building')
            ->where(fn ($q) => $q->where('status', 'available')->orWhere('id', $contract->room_id))
            ->orderBy('building_id')->orderBy('room_number')->get();
        $tenants = Tenant::orderBy('full_name')->get();

        return view('contracts.form', compact('contract', 'rooms', 'tenants'));
    }

    public function update(Request $request, Contract $contract): RedirectResponse
    {
        $data = $request->validate([
            'contract_no' => ['required', 'string', 'max:40', Rule::unique('contracts', 'contract_no')->ignore($contract->id)],
            'room_id' => ['required', 'exists:rooms,id'],
            'tenant_id' => ['required', 'exists:tenants,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'monthly_rent' => ['required', 'numeric', 'min:0'],
            'deposit_amount' => ['required', 'numeric', 'min:0'],
            'extra_service_fee' => ['required', 'numeric', 'min:0'],
            'billing_day' => ['required', 'integer', 'min:1', 'max:28'],
            'status' => ['required', Rule::in(['active', 'expired', 'terminated'])],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($contract, $data) {
            $oldRoomId = $contract->room_id;
            $contract->update($data);

            if ($oldRoomId !== (int) $data['room_id']) {
                Room::where('id', $oldRoomId)->update(['status' => 'available']);
            }

            Room::where('id', $data['room_id'])->update([
                'status' => $data['status'] === 'active' ? 'occupied' : 'available',
            ]);
        });

        return redirect()->route('contracts.show', $contract)->with('success', 'បានកែប្រែកុងត្រាដោយជោគជ័យ។');
    }

    public function terminate(Contract $contract): RedirectResponse
    {
        DB::transaction(function () use ($contract) {
            $contract->update(['status' => 'terminated']);
            $contract->room()->update(['status' => 'available']);
        });

        return redirect()->route('contracts.show', $contract)->with('success', 'បានបញ្ចប់កុងត្រា និងប្តូរបន្ទប់ទៅ Available រួចរាល់។');
    }
}

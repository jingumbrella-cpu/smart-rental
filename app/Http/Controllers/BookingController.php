<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Services\TelegramBotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $query = RoomBooking::with(['room.building', 'tenant', 'reviewer', 'contract']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $bookings = $query->latest()->paginate(20)->withQueryString();
        $pendingCount = RoomBooking::where('status', 'pending')->count();

        return view('bookings.index', compact('bookings', 'pendingCount'));
    }

    public function approve(RoomBooking $booking, TelegramBotService $bot): RedirectResponse
    {
        if ($booking->status !== 'pending') {
            return back()->with('error', 'សំណើកក់នេះត្រូវបានពិនិត្យរួចហើយ។');
        }

        $rejectedCompetitors = collect();

        $contract = DB::transaction(function () use ($booking, &$rejectedCompetitors) {
            $room = Room::lockForUpdate()->findOrFail($booking->room_id);

            if ($room->status !== 'available') {
                return null;
            }

            $contractNo = sprintf('CTR-%s-%03d', now()->format('Y'), Contract::count() + 1);
            while (Contract::where('contract_no', $contractNo)->exists()) {
                $contractNo .= rand(1, 9);
            }

            $contract = Contract::create([
                'contract_no' => $contractNo,
                'room_id' => $room->id,
                'tenant_id' => $booking->tenant_id,
                'start_date' => $booking->move_in_date,
                'end_date' => $booking->move_in_date->copy()->addMonths($booking->duration_months)->subDay(),
                'monthly_rent' => $booking->monthly_rent,
                'deposit_amount' => $booking->deposit_amount,
                'extra_service_fee' => 0,
                'billing_day' => 1,
                'status' => 'active',
                'notes' => "Auto-created from booking {$booking->booking_no}",
            ]);

            $room->update(['status' => 'occupied']);

            $booking->update([
                'status' => 'approved',
                'contract_id' => $contract->id,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            // Prevent double-booking: auto-reject other pending bookings for this exact room
            $rejectedCompetitors = RoomBooking::with('tenant')
                ->where('room_id', $room->id)
                ->where('id', '!=', $booking->id)
                ->where('status', 'pending')
                ->get();

            foreach ($rejectedCompetitors as $comp) {
                $comp->update([
                    'status' => 'rejected',
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                    'rejection_reason' => 'បន្ទប់នេះត្រូវបានអនុម័តឱ្យអ្នកជួលផ្សេងរួចហើយ។',
                ]);
            }

            return $contract;
        });

        if (! $contract) {
            return back()->with('error', 'មិនអាចអនុម័តបានទេ ព្រោះបន្ទប់នេះមិនទំនេរទៀតទេ (Double-booking prevented)។');
        }

        $booking->load(['room.building', 'tenant']);
        if ($booking->tenant?->telegram_chat_id) {
            $bot->sendMessage(
                $booking->tenant->telegram_chat_id,
                "🎉 <b>ការកក់បន្ទប់ត្រូវបានអនុម័ត!</b>\nលេខកក់: {$booking->booking_no}\nកុងត្រា: <b>{$contract->contract_no}</b>\nបន្ទប់: <b>{$booking->room->full_label}</b>\nថ្ងៃចូល: {$contract->start_date->format('d M Y')}\nសូមស្វាគមន៍!"
            );
        }

        foreach ($rejectedCompetitors as $comp) {
            if ($comp->tenant?->telegram_chat_id) {
                $bot->sendMessage(
                    $comp->tenant->telegram_chat_id,
                    "ℹ️ សំណើកក់ <b>{$comp->booking_no}</b> សម្រាប់បន្ទប់ {$booking->room->full_label} មិនអាចអនុម័តបានទេ ព្រោះមានអ្នកជួលផ្សេងបានកក់មុនរួចហើយ។ សូមជ្រើសរើសបន្ទប់ទំនេរផ្សេងទៀតលើ /portal/rooms។"
                );
            }
        }

        return back()->with('success', "បានអនុម័ត {$booking->booking_no}, បង្កើតកុងត្រា {$contract->contract_no}, និងប្តូរបន្ទប់ {$booking->room->full_label} ទៅ Occupied រួចរាល់!");
    }

    public function reject(Request $request, RoomBooking $booking, TelegramBotService $bot): RedirectResponse
    {
        if ($booking->status !== 'pending') {
            return back()->with('error', 'សំណើកក់នេះត្រូវបានពិនិត្យរួចហើយ។');
        }

        $data = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = $data['rejection_reason'] ?: 'ឯកសារអត្តសញ្ញាណប័ណ្ណ ឬប្រាក់កក់មិនគ្រប់គ្រាន់';

        $booking->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $booking->load(['room.building', 'tenant']);
        if ($booking->tenant?->telegram_chat_id) {
            $bot->sendMessage(
                $booking->tenant->telegram_chat_id,
                "❌ <b>សំណើកក់បន្ទប់ត្រូវបានបដិសេធ</b>\nលេខ: {$booking->booking_no}\nបន្ទប់: {$booking->room->full_label}\nមូលហេតុ: {$reason}"
            );
        }

        return back()->with('success', "បានបដិសេធសំណើកក់ {$booking->booking_no} រួចរាល់។");
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\Tenant;
use App\Services\InvoicePdfService;
use App\Services\TelegramBotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class TenantPortalController extends Controller
{
    protected function tenant(): Tenant
    {
        /** @var Tenant $tenant */
        $tenant = Auth::guard('tenant')->user();
        return $tenant;
    }

    public function home(): View
    {
        $tenant = $this->tenant()->load(['activeContracts.room.building']);

        $allInvoices = Invoice::with('room.building')
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('billing_month')
            ->orderByDesc('id')
            ->get();

        $unpaidInvoices = $allInvoices->whereIn('status', ['unpaid', 'partial', 'overdue'])->values();
        $totalDue = round((float) $unpaidInvoices->sum(fn (Invoice $i) => $i->balance_due), 2);
        $pendingSlips = Payment::where('tenant_id', $tenant->id)->where('status', 'pending')->count();
        $openTickets = MaintenanceTicket::where('tenant_id', $tenant->id)->whereIn('status', ['open', 'in_progress'])->count();
        $recentInvoices = $allInvoices->take(5);

        return view('portal.home', compact('tenant', 'totalDue', 'unpaidInvoices', 'pendingSlips', 'openTickets', 'recentInvoices'));
    }

    public function invoices(Request $request): View
    {
        $tenant = $this->tenant();
        $filter = $request->string('status')->toString();

        $query = Invoice::with(['room.building'])
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('billing_month')
            ->orderByDesc('id');

        if ($filter === 'unpaid') {
            $query->whereIn('status', ['unpaid', 'partial', 'overdue']);
        } elseif ($filter === 'paid') {
            $query->where('status', 'paid');
        }

        $invoices = $query->paginate(15)->withQueryString();

        return view('portal.invoices', compact('tenant', 'invoices', 'filter'));
    }

    public function showInvoice(Invoice $invoice): View
    {
        $tenant = $this->tenant();
        abort_unless($invoice->tenant_id === $tenant->id, 403);

        $invoice->load(['room.building', 'contract', 'meterReading', 'payments' => fn ($q) => $q->latest()]);

        return view('portal.invoice-show', compact('tenant', 'invoice'));
    }

    public function downloadInvoicePdf(Invoice $invoice, InvoicePdfService $pdfService): Response
    {
        $tenant = $this->tenant();
        abort_unless($invoice->tenant_id === $tenant->id, 403);

        $invoice->load(['room.building', 'tenant', 'contract', 'meterReading']);

        if (! $invoice->pdf_path || ! Storage::disk('public')->exists($invoice->pdf_path)) {
            $relativePath = $pdfService->generateAndStore($invoice);
            $invoice->update(['pdf_path' => $relativePath]);
        }

        return response(Storage::disk('public')->get($invoice->pdf_path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$invoice->invoice_no}.pdf\"",
        ]);
    }

    public function uploadSlip(Request $request, Invoice $invoice, TelegramBotService $bot): RedirectResponse
    {
        $tenant = $this->tenant();
        abort_unless($invoice->tenant_id === $tenant->id, 403);

        if ($invoice->balance_due <= 0) {
            return back()->with('error', 'វិក្កយបត្រនេះត្រូវបានទូទាត់គ្រប់ចំនួនរួចហើយ។');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:' . $invoice->balance_due],
            'payment_method' => ['required', Rule::in(['khqr', 'bank_transfer'])],
            'slip' => ['required', 'image', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $path = $request->file('slip')->store('slips', 'public');

        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'tenant_id' => $tenant->id,
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'slip_image_path' => $path,
            'payment_date' => now(),
            'status' => 'pending',
            'notes' => $data['notes'] ?: 'Uploaded via Tenant Web Portal',
        ]);

        $invoice->load('room.building');
        $roomLabel = $invoice->room?->full_label ?? '-';
        $bot->notifyAdmin("🔔 <b>Slip ថ្មីពី Tenant Web App</b>\nបន្ទប់: {$roomLabel}\nអ្នកជួល: {$tenant->full_name}\nវិក្កយបត្រ: {$invoice->invoice_no}\nទឹកប្រាក់: \$" . number_format((float) $payment->amount, 2));

        return back()->with('success', "បានផ្ញើបង្កាន់ដៃ (Slip) សម្រាប់ {$invoice->invoice_no} រួចរាល់! សូមរង់ចាំម្ចាស់អគារពិនិត្យ និងអនុម័ត។");
    }

    public function contracts(): View
    {
        $tenant = $this->tenant();
        $contracts = $tenant->contracts()
            ->with('room.building')
            ->orderByDesc('status')
            ->orderByDesc('start_date')
            ->get();

        return view('portal.contracts', compact('tenant', 'contracts'));
    }

    public function tickets(): View
    {
        $tenant = $this->tenant()->load('activeContracts.room.building');
        $tickets = $tenant->maintenanceTickets()
            ->with('room.building')
            ->latest()
            ->paginate(15);

        return view('portal.tickets', compact('tenant', 'tickets'));
    }

    public function storeTicket(Request $request, TelegramBotService $bot): RedirectResponse
    {
        $tenant = $this->tenant()->load('activeContracts.room.building');
        $allowedRoomIds = $tenant->activeContracts->pluck('room_id')->all();

        $data = $request->validate([
            'room_id' => ['required', Rule::in($allowedRoomIds)],
            'category' => ['required', Rule::in(['electrical', 'plumbing', 'ac', 'furniture', 'other'])],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('tickets', 'public')
            : null;

        $ticketNo = sprintf('MNT-%s-%03d', now()->format('Ym'), MaintenanceTicket::count() + 1);
        while (MaintenanceTicket::where('ticket_no', $ticketNo)->exists()) {
            $ticketNo .= rand(1, 9);
        }

        $ticket = MaintenanceTicket::create([
            'ticket_no' => $ticketNo,
            'room_id' => $data['room_id'],
            'tenant_id' => $tenant->id,
            'category' => $data['category'],
            'title' => $data['title'],
            'description' => $data['description'],
            'image_path' => $imagePath,
            'priority' => $data['priority'],
            'status' => 'open',
        ]);

        $ticket->load('room.building');
        $bot->notifyAdmin("🛠️ <b>សំណើជួសជុលថ្មី (Web App)</b>\nលេខ: {$ticket->ticket_no}\nបន្ទប់: {$ticket->room?->full_label}\nបញ្ហា: {$ticket->title}");

        return redirect()->route('portal.tickets')
            ->with('success', "បានផ្ញើសំណើជួសជុលលេខ {$ticket->ticket_no} រួចរាល់!");
    }

    public function profile(): View
    {
        $tenant = $this->tenant()->load('activeContracts.room.building');

        return view('portal.profile', compact('tenant'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $tenant = $this->tenant();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [
            'password.confirmed' => 'ពាក្យសម្ងាត់ថ្មី និងការបញ្ជាក់មិនត្រូវគ្នាទេ។',
        ]);

        if (! $tenant->password || ! Hash::check($validated['current_password'], $tenant->password)) {
            return back()->withErrors(['current_password' => 'ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវទេ។']);
        }

        $tenant->update(['password' => $validated['password']]);

        return back()->with('success', 'បានប្ដូរពាក្យសម្ងាត់ដោយជោគជ័យ!');
    }

    public function rooms(Request $request): View
    {
        $tenant = $this->tenant();
        $query = Room::with('building')->where('status', 'available');

        if ($request->filled('building_id')) {
            $query->where('building_id', $request->integer('building_id'));
        }
        if ($request->filled('max_price')) {
            $query->where('rent_price', '<=', (float) $request->input('max_price'));
        }

        $rooms = $query->orderBy('building_id')->orderBy('floor')->orderBy('room_number')->get();
        $buildings = Building::orderBy('code')->get();
        $selectedRoom = $request->filled('room_id')
            ? $rooms->firstWhere('id', $request->integer('room_id')) ?? Room::with('building')->where('status', 'available')->find($request->integer('room_id'))
            : null;
        $pendingRoomIds = RoomBooking::where('tenant_id', $tenant->id)
            ->where('status', 'pending')
            ->pluck('room_id')
            ->all();

        return view('portal.rooms', compact('tenant', 'rooms', 'buildings', 'selectedRoom', 'pendingRoomIds'));
    }

    public function storeBooking(Request $request, TelegramBotService $bot): RedirectResponse
    {
        $tenant = $this->tenant();

        if (! $tenant->id_card_image_path) {
            return redirect()->route('portal.profile')
                ->with('error', 'សូម Upload រូបភាពអត្តសញ្ញាណប័ណ្ណ (National ID Card) របស់អ្នកជាមុនសិនមុនពេលកក់បន្ទប់។');
        }

        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'move_in_date' => ['required', 'date', 'after_or_equal:today'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:36'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'slip' => ['nullable', 'image', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $room = Room::with('building')->findOrFail($data['room_id']);
        if ($room->status !== 'available') {
            return back()->with('error', "សុំទោស! បន្ទប់ {$room->full_label} មិនទំនេរទៀតទេ។");
        }

        $duplicate = RoomBooking::where('tenant_id', $tenant->id)
            ->where('room_id', $room->id)
            ->where('status', 'pending')
            ->exists();
        if ($duplicate) {
            return redirect()->route('portal.bookings')
                ->with('error', "អ្នកបានដាក់សំណើកក់បន្ទប់ {$room->full_label} រួចហើយ (កំពុងរង់ចាំអនុម័ត)។");
        }

        $slipPath = $request->hasFile('slip') ? $request->file('slip')->store('slips', 'public') : null;
        $bookingNo = sprintf('BKG-%s-%03d', now()->format('Ym'), RoomBooking::count() + 1);
        while (RoomBooking::where('booking_no', $bookingNo)->exists()) {
            $bookingNo .= rand(1, 9);
        }

        $deposit = isset($data['deposit_amount']) && $data['deposit_amount'] !== ''
            ? (float) $data['deposit_amount']
            : (float) $room->rent_price;

        $booking = RoomBooking::create([
            'booking_no' => $bookingNo,
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'move_in_date' => $data['move_in_date'],
            'duration_months' => $data['duration_months'],
            'monthly_rent' => $room->rent_price,
            'deposit_amount' => $deposit,
            'slip_image_path' => $slipPath,
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);

        $bot->notifyAdmin("🛎️ <b>សំណើកក់បន្ទប់ថ្មី</b>\nលេខ: {$booking->booking_no}\nបន្ទប់: {$room->full_label}\nអ្នកជួល: {$tenant->full_name} ({$tenant->phone})\nថ្ងៃចូល: {$booking->move_in_date->format('d M Y')} ({$booking->duration_months} ខែ)\nប្រាក់កក់: \$" . number_format($deposit, 2));

        return redirect()->route('portal.bookings')
            ->with('success', "បានដាក់សំណើកក់បន្ទប់ {$room->full_label} ({$booking->booking_no}) រួចរាល់! សូមរង់ចាំម្ចាស់អគារពិនិត្យ និងអនុម័ត។");
    }

    public function bookings(): View
    {
        $tenant = $this->tenant();
        $bookings = $tenant->bookings()
            ->with(['room.building', 'contract'])
            ->latest()
            ->paginate(15);

        return view('portal.bookings', compact('tenant', 'bookings'));
    }

    public function cancelBooking(RoomBooking $booking): RedirectResponse
    {
        $tenant = $this->tenant();
        abort_unless($booking->tenant_id === $tenant->id, 403);

        if ($booking->status !== 'pending') {
            return back()->with('error', 'អាចបោះបង់បានតែសំណើដែលនៅ pending ប៉ុណ្ណោះ។');
        }

        $booking->update(['status' => 'cancelled']);

        return back()->with('success', "បានបោះបង់សំណើកក់ {$booking->booking_no} រួចរាល់។");
    }

    public function uploadIdCard(Request $request): RedirectResponse
    {
        $tenant = $this->tenant();
        $data = $request->validate([
            'national_id' => ['required', 'string', 'max:50'],
            'id_card_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $request->file('id_card_image')->store('id_cards', 'public');
        $tenant->update([
            'national_id' => $data['national_id'],
            'id_card_image_path' => $path,
        ]);

        return back()->with('success', 'បាន Upload រូបភាពអត្តសញ្ញាណប័ណ្ណដោយជោគជ័យ!');
    }
}

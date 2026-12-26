<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceTicket;
use App\Services\TelegramBotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaintenanceTicketController extends Controller
{
    public function index(Request $request): View
    {
        $query = MaintenanceTicket::with(['room.building', 'tenant']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $tickets = $query->latest()->paginate(15)->withQueryString();
        $openCount = MaintenanceTicket::whereIn('status', ['open', 'in_progress'])->count();

        return view('tickets.index', compact('tickets', 'openCount'));
    }

    public function update(Request $request, MaintenanceTicket $ticket, TelegramBotService $bot): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved'])],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['status'] === 'resolved' && ! $ticket->resolved_at) {
            $data['resolved_at'] = now();
        } elseif ($data['status'] !== 'resolved') {
            $data['resolved_at'] = null;
        }

        $ticket->update($data);
        $ticket->load(['room', 'tenant']);

        if ($ticket->status === 'resolved' && $ticket->tenant?->telegram_chat_id) {
            $bot->sendMessage(
                $ticket->tenant->telegram_chat_id,
                "✅ <b>សំណើជួសជុលត្រូវបានដោះស្រាយរួចរាល់!</b>\nលេខ: {$ticket->ticket_no}\nបន្ទប់: {$ticket->room->full_label}\nបញ្ហា: {$ticket->title}" . ($ticket->admin_notes ? "\nកំណត់ចំណាំ: {$ticket->admin_notes}" : '')
            );
        }

        return back()->with('success', "បានធ្វើបច្ចុប្បន្នភាពសំណើ {$ticket->ticket_no} រួចរាល់។");
    }
}

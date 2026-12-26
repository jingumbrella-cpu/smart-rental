<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\TelegramBotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Payment::with(['invoice.room.building', 'tenant', 'verifier']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $payments = $query->latest()->paginate(20)->withQueryString();
        $pendingCount = Payment::where('status', 'pending')->count();

        return view('payments.index', compact('payments', 'pendingCount'));
    }

    public function approve(Payment $payment, TelegramBotService $bot): RedirectResponse
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'បង្កាន់ដៃនេះត្រូវបានពិនិត្យរួចហើយ។');
        }

        DB::transaction(function () use ($payment) {
            $payment->update([
                'status' => 'approved',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $payment->invoice->refreshPaymentStatus();
        });

        $payment->load(['invoice.room', 'tenant']);
        if ($payment->tenant?->telegram_chat_id) {
            $bot->sendMessage(
                $payment->tenant->telegram_chat_id,
                "✅ <b>ការបង់ប្រាក់ត្រូវបានអនុម័ត!</b>\nវិក្កយបត្រ: {$payment->invoice->invoice_no}\nទឹកប្រាក់: \$" . number_format((float) $payment->amount, 2) . "\nស្ថានភាពវិក្កយបត្រ: <b>" . strtoupper($payment->invoice->status) . "</b>\nអរគុណសម្រាប់ការទូទាត់!"
            );
        }

        return back()->with('success', "បានអនុម័តការបង់ប្រាក់សម្រាប់ {$payment->invoice->invoice_no} រួចរាល់។");
    }

    public function reject(Request $request, Payment $payment, TelegramBotService $bot): RedirectResponse
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'បង្កាន់ដៃនេះត្រូវបានពិនិត្យរួចហើយ។');
        }

        $data = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = $data['rejection_reason'] ?: 'រូបភាព Slip មិនច្បាស់ ឬទឹកប្រាក់មិនត្រូវគ្នា';

        $payment->update([
            'status' => 'rejected',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $payment->load(['invoice', 'tenant']);
        if ($payment->tenant?->telegram_chat_id) {
            $bot->sendMessage(
                $payment->tenant->telegram_chat_id,
                "❌ <b>ការផ្ទៀងផ្ទាត់បង្កាន់ដៃ (Slip) មិនជោគជ័យ</b>\nវិក្កយបត្រ: {$payment->invoice->invoice_no}\nមូលហេតុ: {$reason}\n\nសូមពិនិត្យ និងផ្ញើរូបភាព Slip ថ្មីម្តងទៀត។"
            );
        }

        return back()->with('success', 'បានបដិសេធបង្កាន់ដៃ និងជូនដំណឹងទៅអ្នកជួលរួចរាល់។');
    }
}

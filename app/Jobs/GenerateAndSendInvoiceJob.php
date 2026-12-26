<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\InvoicePdfService;
use App\Services\TelegramBotService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class GenerateAndSendInvoiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Invoice $invoice)
    {
    }

    public function handle(InvoicePdfService $pdfService, TelegramBotService $bot): void
    {
        $startedAt = microtime(true);

        $invoice = $this->invoice->fresh(['room.building', 'tenant', 'contract', 'meterReading']);
        if (! $invoice) {
            return;
        }

        // 1. Render PDF invoice (mPDF Khmer shaping when installed, DomPDF fallback)
        $relativePath = $pdfService->generateAndStore($invoice);
        $updates = ['pdf_path' => $relativePath];

        // 2. Send PDF to tenant via Telegram Bot API if linked & configured
        $chatId = $invoice->tenant?->telegram_chat_id;
        if ($chatId && $bot->isConfigured()) {
            $sent = $bot->sendInvoicePdf($chatId, $invoice, Storage::disk('public')->path($relativePath));
            if ($sent) {
                $updates['sent_at'] = now();
            }
        }

        // 3. Record empirical evaluation timing in ms
        $updates['queue_dispatch_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
        $invoice->update($updates);
    }
}

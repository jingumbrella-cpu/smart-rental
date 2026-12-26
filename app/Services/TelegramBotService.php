<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TelegramBotService
{
    protected ?string $botToken;

    public function __construct()
    {
        $this->botToken = config('rental.telegram.bot_token');
    }

    public function isConfigured(): bool
    {
        return ! empty($this->botToken);
    }

    public function sendMessage(string $chatId, string $text, array $extra = []): bool
    {
        if (! $this->isConfigured()) {
            Log::info('Telegram sendMessage skipped (no bot token)', ['chat_id' => $chatId, 'text' => $text]);
            return false;
        }

        try {
            $response = Http::timeout(15)->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", array_merge([
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
            ], $extra));

            if (! $response->successful()) {
                Log::warning('Telegram sendMessage failed', [
                    'chat_id' => $chatId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram sendMessage exception', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function sendInvoicePdf(string $chatId, Invoice $invoice, string $fullPdfPath): bool
    {
        if (! $this->isConfigured() || ! file_exists($fullPdfPath)) {
            return false;
        }

        $caption = sprintf(
            "វិក្កយបត្រ %s\nបន្ទប់: %s | ខែ: %s\nទឹកប្រាក់ត្រូវបង់: \$%s\nថ្ងៃផុតកំណត់: %s\n\nសូមស្កេន KHQR ក្នុង PDF រួចផ្ញើរូបភាព Slip មកទីនេះ។",
            $invoice->invoice_no,
            $invoice->room?->full_label ?? '-',
            $invoice->billing_month,
            number_format((float) $invoice->total_amount, 2),
            optional($invoice->due_date)->format('d M Y')
        );

        try {
            $pdfBytes = file_get_contents($fullPdfPath);
            if ($pdfBytes === false) {
                Log::warning('Telegram sendInvoicePdf could not read PDF file', ['path' => $fullPdfPath]);
                return false;
            }

            $response = Http::timeout(20)
                ->attach('document', $pdfBytes, "{$invoice->invoice_no}.pdf")
                ->post("https://api.telegram.org/bot{$this->botToken}/sendDocument", [
                    'chat_id' => $chatId,
                    'caption' => $caption,
                ]);

            if (! $response->successful()) {
                Log::warning('Telegram sendInvoicePdf failed', [
                    'chat_id' => $chatId,
                    'invoice_id' => $invoice->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram sendInvoicePdf exception', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Download a Telegram photo file_id and save it to public storage.
     */
    public function downloadPhoto(string $fileId, string $folder): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $meta = Http::timeout(15)->get("https://api.telegram.org/bot{$this->botToken}/getFile", [
                'file_id' => $fileId,
            ]);

            if (! $meta->successful() || empty($meta->json('result.file_path'))) {
                return null;
            }

            $filePath = $meta->json('result.file_path');
            $ext = pathinfo($filePath, PATHINFO_EXTENSION) ?: 'jpg';

            $fileRes = Http::timeout(20)->get("https://api.telegram.org/file/bot{$this->botToken}/{$filePath}");
            if (! $fileRes->successful()) {
                return null;
            }

            $relativePath = trim($folder, '/') . '/' . uniqid('tg_', true) . '.' . $ext;
            Storage::disk('public')->put($relativePath, $fileRes->body());

            return $relativePath;
        } catch (\Throwable $e) {
            Log::error('Telegram downloadPhoto exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function notifyAdmin(string $text): bool
    {
        $adminChatId = config('rental.telegram.admin_chat_id');
        if (! $adminChatId) {
            return false;
        }

        return $this->sendMessage($adminChatId, $text);
    }

    public function setWebhook(string $url, ?string $secretToken = null): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'description' => 'TELEGRAM_BOT_TOKEN is not configured.'];
        }

        $payload = ['url' => $url];
        if (! empty($secretToken)) {
            $payload['secret_token'] = $secretToken;
        }

        $response = Http::timeout(15)->post("https://api.telegram.org/bot{$this->botToken}/setWebhook", $payload);

        return $response->json() ?? ['ok' => false, 'description' => 'Invalid response from Telegram API.'];
    }
}

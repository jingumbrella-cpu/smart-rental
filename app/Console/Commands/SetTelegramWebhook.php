<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class SetTelegramWebhook extends Command
{
    protected $signature = 'telegram:set-webhook {url? : Public HTTPS base URL (e.g. https://xxxx.ngrok-free.app)}';

    protected $description = 'Register the Telegram Bot HTTPS Webhook URL with Telegram API';

    public function handle(TelegramBotService $bot): int
    {
        $baseUrl = $this->argument('url') ?: config('rental.telegram.webhook_url');
        if (! $baseUrl) {
            $this->error('Please provide an HTTPS URL or set TELEGRAM_WEBHOOK_URL in .env');
            return self::FAILURE;
        }

        $webhookUrl = rtrim($baseUrl, '/');
        if (! str_ends_with($webhookUrl, '/telegram/webhook')) {
            $webhookUrl .= '/telegram/webhook';
        }

        $result = $bot->setWebhook($webhookUrl, config('rental.telegram.webhook_secret'));

        if (! empty($result['ok'])) {
            $this->info("Webhook registered successfully: {$webhookUrl}");
            return self::SUCCESS;
        }

        $this->error('Failed to set webhook: ' . ($result['description'] ?? json_encode($result)));
        return self::FAILURE;
    }
}

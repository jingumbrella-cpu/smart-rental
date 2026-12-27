<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\InvoicePdfService;
use App\Services\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TelegramWebhookController extends Controller
{
    public function handle(Request $request, TelegramBotService $bot, InvoicePdfService $pdfService): JsonResponse
    {
        $expectedSecret = config('rental.telegram.webhook_secret');
        if (! empty($expectedSecret)) {
            $headerSecret = $request->header('X-Telegram-Bot-Api-Secret-Token');
            if (! hash_equals($expectedSecret, (string) $headerSecret)) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized webhook'], 403);
            }
        }

        try {
            $message = $request->input('message');
            if (! is_array($message) || empty($message['chat']['id'])) {
                return response()->json(['ok' => true]);
            }

            $chatId = (string) $message['chat']['id'];
            $username = $message['from']['username'] ?? null;
            $text = trim((string) ($message['text'] ?? ''));
            $caption = trim((string) ($message['caption'] ?? ''));
            $photos = $message['photo'] ?? null;

            // Normalize command (handles "/invoice@botname" and case differences)
            $parts = preg_split('/\s+/', $text) ?: [];
            $firstWord = $parts[0] ?? '';
            $command = strtolower(explode('@', $firstWord)[0]);
            $argText = trim(substr($text, strlen($firstWord)));

            // 1. Deep-link account linking: /start <token>
            if ($command === '/start') {
                $token = $parts[1] ?? null;

                if (! $token) {
                    $bot->sendMessage($chatId, "សួស្តី! សូមស្កេន QR Code ឬចុចលីងភ្ជាប់គណនីដែលម្ចាស់អគារបានផ្តល់ឱ្យដើម្បីភ្ជាប់បន្ទប់របស់អ្នក។");
                    return response()->json(['ok' => true]);
                }

                $tenant = Tenant::where('link_token', $token)->first();
                if (! $tenant) {
                    $bot->sendMessage($chatId, "Token ភ្ជាប់គណនីមិនត្រឹមត្រូវ ឬផុតកំណត់ហើយ។ សូមទាក់ទងម្ចាស់អគារ។");
                    return response()->json(['ok' => true]);
                }

                // Safely unlink this chat_id from any previous tenant to prevent UNIQUE constraint 500 error
                Tenant::where('telegram_chat_id', $chatId)
                    ->where('id', '!=', $tenant->id)
                    ->update([
                        'telegram_chat_id' => null,
                        'telegram_username' => null,
                        'telegram_linked_at' => null,
                    ]);

                $tenant->update([
                    'telegram_chat_id' => $chatId,
                    'telegram_username' => $username,
                    'telegram_linked_at' => now(),
                ]);

                $tenant->load('activeContracts.room.building');
                $roomLabel = $tenant->active_room_labels;
                $portalUrl = $tenant->portal_auto_login_url;
                $bot->sendMessage($chatId, "✅ ភ្ជាប់គណនីជោគជ័យ!\n\nឈ្មោះ: <b>{$tenant->full_name}</b>\nបន្ទប់: <b>{$roomLabel}</b>\n\nពាក្យបញ្ជា:\n• /invoice - មើលវិក្កយបត្រទាំងអស់ (ឬ /invoice A-101)\n• /history - ប្រវត្តិវិក្កយបត្រ\n• /repair <i>បញ្ហា</i> - រាយការណ៍ជួសជុល (ឬ /repair A-101 <i>បញ្ហា</i>)\n• ផ្ញើរូបភាព Slip (ដាក់លេខបន្ទប់ ឬលេខវិក្កយបត្រក្នុង caption បើមានច្រើនបន្ទប់)\n\n🌐 <b>Tenant Web App:</b> <a href=\"{$portalUrl}\">ចុចបើកនៅទីនេះ</a>");

                return response()->json(['ok' => true]);
            }

            // All other commands require a linked tenant
            $tenant = Tenant::with(['activeContracts.room.building'])->where('telegram_chat_id', $chatId)->first();
            if (! $tenant) {
                $bot->sendMessage($chatId, "គណនី Telegram នេះមិនទាន់បានភ្ជាប់ទៅបន្ទប់ទេ។ សូមប្រើលីង Deep-Link ពីម្ចាស់អគារ។");
                return response()->json(['ok' => true]);
            }

            // 2. Photo upload: repair ticket OR payment slip
            if (is_array($photos) && count($photos) > 0) {
                $largestPhoto = end($photos);
                $fileId = $largestPhoto['file_id'] ?? null;

                if (str_starts_with(strtolower($caption), '/repair')) {
                    $desc = trim(substr($caption, 7)) ?: 'សំណើជួសជុលភ្ជាប់រូបភាព';
                    $path = $fileId ? $bot->downloadPhoto($fileId, 'tickets') : null;
                    $this->createRepairTicket($tenant, $desc, $path, $bot, $chatId);
                    return response()->json(['ok' => true]);
                }

                // Match payment slip to the exact unpaid invoice (supports invoice_no or room label in caption!)
                $unpaidInvoices = Invoice::with('room.building')
                    ->where('tenant_id', $tenant->id)
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->orderBy('due_date')
                    ->orderByDesc('billing_month')
                    ->get();

                if ($unpaidInvoices->isEmpty()) {
                    $bot->sendMessage($chatId, "បច្ចុប្បន្នអ្នកមិនមានវិក្កយបត្រមិនទាន់បង់ទេ។ អរគុណ!");
                    return response()->json(['ok' => true]);
                }

                $invoice = $this->matchInvoiceFromText($unpaidInvoices, $caption) ?? $unpaidInvoices->first();
                $slipPath = $fileId ? $bot->downloadPhoto($fileId, 'slips') : null;

                $payment = Payment::create([
                    'invoice_id' => $invoice->id,
                    'tenant_id' => $tenant->id,
                    'amount' => $invoice->balance_due,
                    'payment_method' => 'khqr',
                    'slip_image_path' => $slipPath,
                    'payment_date' => now(),
                    'status' => 'pending',
                    'notes' => $caption ?: 'Uploaded via Telegram Bot',
                ]);

                $roomLabel = $invoice->room?->full_label ?? '-';
                $remaining = $unpaidInvoices->where('id', '!=', $invoice->id);
                $extraNote = '';
                if ($remaining->isNotEmpty()) {
                    $remList = $remaining->map(fn ($r) => "{$r->room?->full_label} ({$r->invoice_no}: \$" . number_format((float) $r->balance_due, 2) . ")")->implode(', ');
                    $extraNote = "\n\n📌 បន្ទប់ផ្សេងទៀតដែលមិនទាន់បង់៖ {$remList}";
                }

                $bot->sendMessage($chatId, "📩 យើងបានទទួលរូបភាពបង្កាន់ដៃ (Slip) សម្រាប់វិក្កយបត្រ <b>{$invoice->invoice_no}</b> (បន្ទប់ <b>{$roomLabel}</b> • \$" . number_format((float) $payment->amount, 2) . ") រួចរាល់!\nសូមរង់ចាំម្ចាស់អគារពិនិត្យ និងអនុម័ត។{$extraNote}");

                $bot->notifyAdmin("🔔 <b>Slip ថ្មីរង់ចាំអនុម័ត</b>\nបន្ទប់: {$roomLabel}\nអ្នកជួល: {$tenant->full_name}\nវិក្កយបត្រ: {$invoice->invoice_no}\nទឹកប្រាក់: \$" . number_format((float) $payment->amount, 2));

                return response()->json(['ok' => true]);
            }

            // 3. /invoice - sends ALL current invoices (multi-room support!)
            //    Supports optional filter: /invoice A-102 or /invoice 2026-12
            if ($command === '/invoice') {
                $baseQuery = Invoice::with(['room.building', 'tenant', 'contract', 'meterReading'])
                    ->where('tenant_id', $tenant->id)
                    ->orderByDesc('billing_month')
                    ->orderByDesc('id');

                $allInvoices = $baseQuery->get();

                if ($allInvoices->isEmpty()) {
                    $bot->sendMessage($chatId, "មិនទាន់មានវិក្កយបត្រសម្រាប់អ្នកទេ។");
                    return response()->json(['ok' => true]);
                }

                if ($argText !== '') {
                    $needle = strtolower($argText);
                    $invoicesToSend = $allInvoices->filter(function (Invoice $inv) use ($needle) {
                        $roomLabel = strtolower($inv->room?->full_label ?? '');
                        $roomNum = strtolower($inv->room?->room_number ?? '');
                        return $inv->billing_month === $needle
                            || strtolower($inv->invoice_no) === $needle
                            || $roomLabel === $needle
                            || $roomNum === $needle;
                    });

                    // If filtering by room, keep the latest invoice for that room
                    if ($invoicesToSend->isNotEmpty() && ! preg_match('/^\d{4}-\d{2}$/', $needle)) {
                        $invoicesToSend = collect([$invoicesToSend->first()]);
                    }

                    if ($invoicesToSend->isEmpty()) {
                        $bot->sendMessage($chatId, "រកមិនឃើញវិក្កយបត្រសម្រាប់ <b>{$argText}</b> ទេ។\nបន្ទប់របស់អ្នក៖ {$tenant->active_room_labels}");
                        return response()->json(['ok' => true]);
                    }
                } else {
                    // Send ALL unpaid/partial/overdue invoices + latest invoice for EVERY rented room!
                    $latestPerRoom = $allInvoices->groupBy('room_id')->map(fn ($group) => $group->first())->values();
                    $unpaid = $allInvoices->whereIn('status', ['unpaid', 'partial', 'overdue']);
                    $invoicesToSend = $unpaid->merge($latestPerRoom)->unique('id')->sortBy([
                        ['billing_month', 'desc'],
                        ['room_id', 'asc'],
                    ])->values();
                }

                foreach ($invoicesToSend as $invoice) {
                    $sentPdf = false;
                    try {
                        if (! $invoice->pdf_path || ! Storage::disk('public')->exists($invoice->pdf_path)) {
                            $relativePath = $pdfService->generateAndStore($invoice);
                            $invoice->update(['pdf_path' => $relativePath]);
                        }

                        $sentPdf = $bot->sendInvoicePdf($chatId, $invoice, Storage::disk('public')->path($invoice->pdf_path));
                    } catch (\Throwable $pdfError) {
                        Log::error('Webhook /invoice PDF generation failed', [
                            'invoice_id' => $invoice->id,
                            'error' => $pdfError->getMessage(),
                        ]);
                    }

                    if (! $sentPdf) {
                        $bot->sendMessage($chatId, sprintf(
                            "📄 <b>វិក្កយបត្រ %s</b>\nបន្ទប់: %s | ខែ: %s\nសរុប: \$%s\nបានបង់: \$%s\nនៅខ្វះ: \$%s\nស្ថានភាព: <b>%s</b>",
                            $invoice->invoice_no,
                            $invoice->room?->full_label ?? '-',
                            $invoice->billing_month,
                            number_format((float) $invoice->total_amount, 2),
                            number_format((float) $invoice->paid_amount, 2),
                            number_format((float) $invoice->balance_due, 2),
                            strtoupper($invoice->status)
                        ));
                    }
                }

                // Multi-room combined summary message!
                if ($invoicesToSend->count() > 1) {
                    $totalDue = $invoicesToSend->sum(fn ($i) => $i->balance_due);
                    $summaryLines = ["📊 <b>សរុបវិក្កយបត្រទាំង {$invoicesToSend->count()} បន្ទប់:</b>"];
                    foreach ($invoicesToSend as $inv) {
                        $summaryLines[] = "• បន្ទប់ <b>{$inv->room?->full_label}</b> ({$inv->billing_month}) | {$inv->invoice_no} | \$" . number_format((float) $inv->total_amount, 2) . " ({$inv->status})";
                    }
                    $summaryLines[] = "\n💵 ទឹកប្រាក់នៅខ្វះសរុប: <b>\$" . number_format((float) $totalDue, 2) . "</b>";
                    $summaryLines[] = "💡 ពេលផ្ញើ Slip សូមសរសេរលេខបន្ទប់ក្នុង caption (ឧ. <code>A-101</code>)";
                    $bot->sendMessage($chatId, implode("\n", $summaryLines));
                }

                return response()->json(['ok' => true]);
            }

            // 4. /history - last 10 invoices with room labels
            if ($command === '/history') {
                $invoices = Invoice::with('room.building')
                    ->where('tenant_id', $tenant->id)
                    ->orderByDesc('billing_month')
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get();

                if ($invoices->isEmpty()) {
                    $bot->sendMessage($chatId, "មិនទាន់មានប្រវត្តិវិក្កយបត្រទេ។");
                    return response()->json(['ok' => true]);
                }

                $lines = ["<b>ប្រវត្តិវិក្កយបត្រ ({$invoices->count()} ចុងក្រោយ):</b>"];
                foreach ($invoices as $inv) {
                    $roomLabel = $inv->room?->full_label ?? '-';
                    $lines[] = "• {$inv->billing_month} | <b>{$roomLabel}</b> | {$inv->invoice_no} | \$" . number_format((float) $inv->total_amount, 2) . " ({$inv->status})";
                }

                $bot->sendMessage($chatId, implode("\n", $lines));
                return response()->json(['ok' => true]);
            }

            // 5. /repair [room] <description>
            if ($command === '/repair') {
                if ($argText === '') {
                    $bot->sendMessage($chatId, "សូមសរសេរបញ្ជាក់បញ្ហា បន្ទាប់ពី /repair\nឧទាហរណ៍: <code>/repair ម៉ាស៊ីនត្រជាក់មិនត្រជាក់</code>\nឬបើមានច្រើនបន្ទប់: <code>/repair A-101 ម៉ាស៊ីនត្រជាក់មិនត្រជាក់</code>");
                    return response()->json(['ok' => true]);
                }

                $this->createRepairTicket($tenant, $argText, null, $bot, $chatId);
                return response()->json(['ok' => true]);
            }

            // Default help menu
            $portalUrl = $tenant->portal_auto_login_url;
            $bot->sendMessage($chatId, "សួស្តី <b>{$tenant->full_name}</b> (បន្ទប់: <b>{$tenant->active_room_labels}</b>)!\nពាក្យបញ្ជាដែលអាចប្រើបាន:\n• /invoice - មើលវិក្កយបត្រគ្រប់បន្ទប់ (ឬ /invoice A-101)\n• /history - ប្រវត្តិបង់ប្រាក់\n• /repair <i>បញ្ហា</i> - រាយការណ៍ជួសជុល\n• ផ្ញើរូបភាព Slip ដើម្បីផ្ញើភស្តុតាងបង់ប្រាក់\n\n🌐 <b>Tenant Web App:</b> <a href=\"{$portalUrl}\">ចុចបើកនៅទីនេះ</a>");
        } catch (\Throwable $e) {
            Log::error('Telegram webhook exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        // Always return 200 OK to prevent Telegram from deadlocking the webhook retry queue
        return response()->json(['ok' => true]);
    }

    protected function matchInvoiceFromText($invoices, string $text): ?Invoice
    {
        $clean = strtolower(trim($text));
        if ($clean === '') {
            return null;
        }

        foreach ($invoices as $inv) {
            if (str_contains($clean, strtolower($inv->invoice_no))) {
                return $inv;
            }
            $label = strtolower($inv->room?->full_label ?? '');
            if ($label !== '' && str_contains($clean, $label)) {
                return $inv;
            }
            $num = strtolower($inv->room?->room_number ?? '');
            if ($num !== '' && preg_match('/\b' . preg_quote($num, '/') . '\b/', $clean)) {
                return $inv;
            }
        }

        return null;
    }

    protected function createRepairTicket(Tenant $tenant, string $description, ?string $imagePath, TelegramBotService $bot, string $chatId): void
    {
        $contracts = $tenant->relationLoaded('activeContracts')
            ? $tenant->activeContracts
            : $tenant->activeContracts()->with('room.building')->get();

        if ($contracts->isEmpty()) {
            $bot->sendMessage($chatId, "រកមិនឃើញបន្ទប់សកម្មសម្រាប់គណនីរបស់អ្នកទេ។");
            return;
        }

        $room = $contracts->first()->room;
        $firstToken = preg_split('/\s+/', trim($description))[0] ?? '';
        $needle = strtolower($firstToken);

        foreach ($contracts as $c) {
            $label = strtolower($c->room?->full_label ?? '');
            $num = strtolower($c->room?->room_number ?? '');
            if ($needle !== '' && ($needle === $label || $needle === $num)) {
                $room = $c->room;
                $stripped = trim(substr(trim($description), strlen($firstToken)));
                if ($stripped !== '') {
                    $description = $stripped;
                }
                break;
            }
        }

        $ticketNo = sprintf('MNT-%s-%03d', now()->format('Ym'), MaintenanceTicket::count() + 1);
        while (MaintenanceTicket::where('ticket_no', $ticketNo)->exists()) {
            $ticketNo .= rand(1, 9);
        }

        $ticket = MaintenanceTicket::create([
            'ticket_no' => $ticketNo,
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'category' => 'other',
            'title' => mb_substr($description, 0, 80),
            'description' => $description,
            'image_path' => $imagePath,
            'priority' => 'medium',
            'status' => 'open',
        ]);

        $bot->sendMessage($chatId, "🛠️ បានកត់ត្រាសំណើជួសជុលលេខ <b>{$ticket->ticket_no}</b> សម្រាប់បន្ទប់ <b>{$room->full_label}</b> រួចរាល់។\nក្រុមការងារនឹងពិនិត្យក្នុងពេលឆាប់ៗ។");
        $bot->notifyAdmin("🛠️ <b>សំណើជួសជុលថ្មី</b>\nលេខ: {$ticket->ticket_no}\nបន្ទប់: {$room->full_label}\nបញ្ហា: {$description}");
    }
}

<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SprintThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
        Config::set('rental.telegram.bot_token', 'fake-token');
        Config::set('rental.telegram.webhook_secret', 'secret123');
        Http::fake([
            'https://api.telegram.org/botfake-token/getFile*' => Http::response(['ok' => true, 'result' => ['file_path' => 'photos/slip.jpg']]),
            'https://api.telegram.org/file/botfake-token/*' => Http::response('fake-image-bytes', 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true]),
        ]);
    }

    public function test_webhook_rejects_invalid_secret(): void
    {
        $this->postJson('/telegram/webhook', ['message' => ['chat' => ['id' => 111], 'text' => '/start']], [
            'X-Telegram-Bot-Api-Secret-Token' => 'wrong',
        ])->assertForbidden();
    }

    public function test_tenant_can_link_telegram_send_slip_and_report_repair(): void
    {
        $invoice = Invoice::where('status', 'unpaid')->firstOrFail();
        $tenant = $invoice->tenant;

        // 1. Link account with /start <token>
        $this->postJson('/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 999888],
                'from' => ['username' => 'dara_test'],
                'text' => "/start {$tenant->link_token}",
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret123'])->assertOk();

        $tenant->refresh();
        $this->assertSame('999888', $tenant->telegram_chat_id);

        // 2. Upload payment slip photo
        $this->postJson('/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 999888],
                'photo' => [['file_id' => 'photo_123']],
                'caption' => 'Paid via ABA KHQR',
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret123'])->assertOk();

        $payment = Payment::where('invoice_id', $invoice->id)->latest()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        Storage::disk('public')->assertExists($payment->slip_image_path);

        // 3. Report repair ticket
        $this->postJson('/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 999888],
                'text' => '/repair AC not cooling',
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret123'])->assertOk();

        $this->assertTrue(MaintenanceTicket::where('tenant_id', $tenant->id)->where('description', 'AC not cooling')->exists());

        // 4. Admin approves payment slip
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/payments')->assertOk();
        $this->actingAs($admin)->get('/tickets')->assertOk();
        $this->actingAs($admin)->post("/payments/{$payment->id}/approve")->assertRedirect();

        $payment->refresh();
        $invoice->refresh();
        $this->assertSame('approved', $payment->status);
        $this->assertSame('paid', $invoice->status);

        // 5. Re-linking same chat_id to another tenant must NOT throw UNIQUE 500 error
        $otherTenant = Tenant::where('id', '!=', $tenant->id)->firstOrFail();
        $this->postJson('/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 999888],
                'from' => ['username' => 'dara_test'],
                'text' => "/start {$otherTenant->link_token}",
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret123'])->assertOk();

        $this->assertNull($tenant->fresh()->telegram_chat_id);
        $this->assertSame('999888', $otherTenant->fresh()->telegram_chat_id);

        // 6. /invoice auto-generates PDF on demand when pdf_path is missing
        $otherInvoice = Invoice::where('tenant_id', $otherTenant->id)->firstOrFail();
        $otherInvoice->update(['pdf_path' => null]);

        $this->postJson('/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 999888],
                'text' => '/invoice',
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret123'])->assertOk();

        $otherInvoice->refresh();
        $this->assertNotNull($otherInvoice->pdf_path);
        Storage::disk('public')->assertExists($otherInvoice->pdf_path);
    }
}

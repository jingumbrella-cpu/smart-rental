<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Room;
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

    public function test_multi_room_tenant_receives_all_invoices_and_matches_room_commands(): void
    {
        $tenant = Tenant::whereHas('contracts', fn ($q) => $q->where('status', 'active'))->firstOrFail();
        $tenant->update(['telegram_chat_id' => '777666', 'telegram_linked_at' => now()]);

        // Give the same tenant a 2nd rented room + invoice
        $secondRoom = Room::where('status', 'available')->firstOrFail();
        $secondContract = Contract::create([
            'contract_no' => 'CTR-MULTI-002',
            'room_id' => $secondRoom->id,
            'tenant_id' => $tenant->id,
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addYear(),
            'monthly_rent' => 250.00,
            'deposit_amount' => 250.00,
            'extra_service_fee' => 10.00,
            'billing_day' => 1,
            'status' => 'active',
        ]);
        $secondRoom->update(['status' => 'occupied']);

        $secondInvoice = Invoice::create([
            'invoice_no' => 'INV-MULTI-002',
            'contract_id' => $secondContract->id,
            'room_id' => $secondRoom->id,
            'tenant_id' => $tenant->id,
            'billing_month' => now()->format('Y-m'),
            'room_rent' => 250.00,
            'electricity_cost' => 20.00,
            'water_cost' => 5.00,
            'extra_services' => 10.00,
            'total_amount' => 285.00,
            'paid_amount' => 0,
            'due_date' => now()->addDays(7),
            'status' => 'unpaid',
        ]);

        // 1. /invoice must send BOTH invoices (2 sendDocument calls) + summary message
        $this->postJson('/telegram/webhook', [
            'message' => ['chat' => ['id' => 777666], 'text' => '/invoice'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret123'])->assertOk();

        Http::assertSent(fn ($req) => str_contains($req->url(), '/sendDocument') && str_contains($req->body(), 'INV-MULTI-002'));
        $docCalls = collect(Http::recorded())->filter(fn ($pair) => str_contains($pair[0]->url(), '/sendDocument'))->count();
        $this->assertGreaterThanOrEqual(2, $docCalls);

        // 2. Photo slip with room label in caption attaches to the 2nd room's exact invoice
        $roomLabel = $secondRoom->fresh('building')->full_label;
        $this->postJson('/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 777666],
                'photo' => [['file_id' => 'multi_slip_1']],
                'caption' => "Paid {$roomLabel}",
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret123'])->assertOk();

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $secondInvoice->id,
            'status' => 'pending',
        ]);

        // 3. /repair with room label targets the exact 2nd room
        $this->postJson('/telegram/webhook', [
            'message' => ['chat' => ['id' => 777666], 'text' => "/repair {$roomLabel} Leaking sink"],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret123'])->assertOk();

        $this->assertDatabaseHas('maintenance_tickets', [
            'room_id' => $secondRoom->id,
            'description' => 'Leaking sink',
        ]);
    }
}

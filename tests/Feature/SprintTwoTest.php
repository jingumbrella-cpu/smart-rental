<?php

namespace Tests\Feature;

use App\Jobs\GenerateAndSendInvoiceJob;
use App\Models\Invoice;
use App\Models\User;
use App\Services\UtilityBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SprintTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    public function test_flat_and_tiered_utility_billing_calculations(): void
    {
        $service = app(UtilityBillingService::class);

        // Flat: 100 kWh * 0.25 = 25.00
        $this->assertSame(25.0, $service->calculateCost(100, 0.25, 'flat', 'electricity'));

        // Tiered electricity (config/rental.php):
        // 0-50 @ 0.15 = 7.50
        // 51-200 (150) @ 0.22 = 33.00
        // 201-220 (20) @ 0.28 = 5.60
        // Total = 46.10
        $this->assertSame(46.1, $service->calculateCost(220, 0.25, 'tiered', 'electricity'));
    }

    public function test_admin_can_access_meters_invoices_and_generate_bulk(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $month = now()->format('Y-m');

        $this->actingAs($admin)->get("/meters?month={$month}")->assertOk();
        $this->actingAs($admin)->get("/invoices?month={$month}")->assertOk();

        $this->actingAs($admin)
            ->post('/invoices/generate', ['billing_month' => $month])
            ->assertRedirect("/invoices?month={$month}");

        $this->assertGreaterThanOrEqual(6, Invoice::where('billing_month', $month)->count());
    }

    public function test_invoice_job_generates_pdf_and_records_timing(): void
    {
        $invoice = Invoice::firstOrFail();

        GenerateAndSendInvoiceJob::dispatchSync($invoice);

        $invoice->refresh();
        $this->assertNotNull($invoice->pdf_path);
        $this->assertNotNull($invoice->queue_dispatch_ms);
        Storage::disk('public')->assertExists($invoice->pdf_path);
    }
}

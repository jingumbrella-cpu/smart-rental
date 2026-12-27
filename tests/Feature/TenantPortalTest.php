<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    public function test_portal_guest_redirects_to_portal_login(): void
    {
        $this->get('/portal')->assertRedirect('/portal/login');
        $this->get('/portal/invoices')->assertRedirect('/portal/login');
        $this->get('/portal/login')->assertOk();
    }

    public function test_tenant_can_login_with_phone_and_magic_link_and_cannot_access_admin(): void
    {
        $tenant = Tenant::where('phone', '012 333 101')->firstOrFail();

        // Login with normalized phone + default password (= phone digits)
        $this->post('/portal/login', [
            'phone' => '012 333 101',
            'password' => '012333101',
        ])->assertRedirect('/portal');

        $this->assertAuthenticatedAs($tenant, 'tenant');

        // Tenant is strictly isolated from Admin/Staff routes
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');

        // Logout & test one-tap magic auto-login
        $this->post('/portal/logout')->assertRedirect('/portal/login');
        $this->get("/portal/auto-login/{$tenant->link_token}")->assertRedirect('/portal');
        $this->assertAuthenticatedAs($tenant, 'tenant');
    }

    public function test_tenant_can_view_multi_room_invoices_upload_slip_submit_ticket_and_change_password(): void
    {
        $invoice = Invoice::where('status', 'unpaid')->firstOrFail();
        $tenant = $invoice->tenant;
        $otherInvoice = Invoice::where('tenant_id', '!=', $tenant->id)->firstOrFail();

        // Add a 2nd room + invoice to verify multi-room support in Portal
        $secondRoom = Room::where('status', 'available')->firstOrFail();
        $secondContract = Contract::create([
            'contract_no' => 'CTR-PORTAL-002',
            'room_id' => $secondRoom->id,
            'tenant_id' => $tenant->id,
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addYear(),
            'monthly_rent' => 200.00,
            'deposit_amount' => 200.00,
            'extra_service_fee' => 10.00,
            'billing_day' => 1,
            'status' => 'active',
        ]);
        $secondRoom->update(['status' => 'occupied']);
        $secondInvoice = Invoice::create([
            'invoice_no' => 'INV-PORTAL-002',
            'contract_id' => $secondContract->id,
            'room_id' => $secondRoom->id,
            'tenant_id' => $tenant->id,
            'billing_month' => now()->format('Y-m'),
            'room_rent' => 200.00,
            'electricity_cost' => 15.00,
            'water_cost' => 5.00,
            'extra_services' => 10.00,
            'total_amount' => 230.00,
            'paid_amount' => 0,
            'due_date' => now()->addDays(7),
            'status' => 'unpaid',
        ]);

        // View all portal pages
        $this->actingAs($tenant, 'tenant')->get('/portal')->assertOk()->assertSee($secondInvoice->invoice_no);
        $this->actingAs($tenant, 'tenant')->get('/portal/invoices')->assertOk()->assertSee($invoice->invoice_no)->assertSee($secondInvoice->invoice_no);
        $this->actingAs($tenant, 'tenant')->get("/portal/invoices/{$invoice->id}")->assertOk();
        $this->actingAs($tenant, 'tenant')->get('/portal/contracts')->assertOk();
        $this->actingAs($tenant, 'tenant')->get('/portal/tickets')->assertOk();
        $this->actingAs($tenant, 'tenant')->get('/portal/profile')->assertOk();

        // Tenant CANNOT view another tenant's invoice
        $this->actingAs($tenant, 'tenant')->get("/portal/invoices/{$otherInvoice->id}")->assertForbidden();

        // Download Khmer PDF invoice
        $pdfRes = $this->actingAs($tenant, 'tenant')->get("/portal/invoices/{$invoice->id}/pdf");
        $pdfRes->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());

        // Upload KHQR payment slip
        $this->actingAs($tenant, 'tenant')->post("/portal/invoices/{$invoice->id}/slip", [
            'amount' => $invoice->balance_due,
            'payment_method' => 'khqr',
            'slip' => UploadedFile::fake()->image('slip.jpg'),
            'notes' => 'Paid via ABA',
        ])->assertRedirect();

        $payment = Payment::where('invoice_id', $invoice->id)->where('notes', 'Paid via ABA')->firstOrFail();
        $this->assertSame('pending', $payment->status);
        Storage::disk('public')->assertExists($payment->slip_image_path);

        // Submit maintenance ticket for the 2nd room
        $this->actingAs($tenant, 'tenant')->post('/portal/tickets', [
            'room_id' => $secondRoom->id,
            'category' => 'ac',
            'priority' => 'high',
            'title' => 'AC not cold',
            'description' => 'Warm air only',
            'image' => UploadedFile::fake()->image('ac.jpg'),
        ])->assertRedirect('/portal/tickets');

        $this->assertDatabaseHas('maintenance_tickets', [
            'room_id' => $secondRoom->id,
            'tenant_id' => $tenant->id,
            'title' => 'AC not cold',
        ]);

        // Self change password
        $defaultPass = Tenant::normalizePhone($tenant->phone);
        $this->actingAs($tenant, 'tenant')->put('/portal/profile/password', [
            'current_password' => $defaultPass,
            'password' => 'MyNewPass1',
            'password_confirmation' => 'MyNewPass1',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('MyNewPass1', $tenant->fresh()->password));
    }
}

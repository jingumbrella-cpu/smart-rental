<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    public function test_public_browse_shows_only_available_rooms(): void
    {
        $available = Room::where('status', 'available')->firstOrFail();
        $occupied = Room::where('status', 'occupied')->firstOrFail();

        $this->get('/browse')
            ->assertOk()
            ->assertSee($available->full_label)
            ->assertDontSee("បន្ទប់ {$occupied->full_label}");
    }

    public function test_registration_requires_national_id_card_image(): void
    {
        $this->post('/portal/register', [
            'full_name' => 'Test Guest',
            'phone' => '099 111 222',
            'national_id' => '010999888',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertSessionHasErrors('id_card_image');
    }

    public function test_full_register_book_and_admin_approve_prevents_double_booking(): void
    {
        $room = Room::where('status', 'available')->firstOrFail();

        // 1. Register new tenant WITH National ID Card
        $this->post('/portal/register', [
            'full_name' => 'Dara New Tenant',
            'phone' => '099 555 666',
            'national_id' => '010555666',
            'id_card_image' => UploadedFile::fake()->image('id_card.jpg'),
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
            'room_id' => $room->id,
        ])->assertRedirect("/portal/rooms?room_id={$room->id}");

        $newTenant = Tenant::where('phone', '099 555 666')->firstOrFail();
        $this->assertNotNull($newTenant->id_card_image_path);
        Storage::disk('public')->assertExists($newTenant->id_card_image_path);

        // 2. New tenant books the room (with deposit slip)
        $this->actingAs($newTenant, 'tenant')->post('/portal/bookings', [
            'room_id' => $room->id,
            'move_in_date' => now()->addDays(5)->toDateString(),
            'duration_months' => 12,
            'deposit_amount' => $room->rent_price,
            'slip' => UploadedFile::fake()->image('deposit_slip.jpg'),
        ])->assertRedirect('/portal/bookings');

        $booking1 = RoomBooking::where('tenant_id', $newTenant->id)->firstOrFail();
        $this->assertSame('pending', $booking1->status);
        Storage::disk('public')->assertExists($booking1->slip_image_path);

        // 3. Competing tenant books the SAME room
        $otherTenant = Tenant::where('id', '!=', $newTenant->id)->firstOrFail();
        $otherTenant->update(['id_card_image_path' => 'id_cards/sample.jpg']);
        $booking2 = RoomBooking::create([
            'booking_no' => 'BKG-COMP-002',
            'room_id' => $room->id,
            'tenant_id' => $otherTenant->id,
            'move_in_date' => now()->addDays(7),
            'duration_months' => 6,
            'monthly_rent' => $room->rent_price,
            'deposit_amount' => $room->rent_price,
            'status' => 'pending',
        ]);

        // 4. Admin views /bookings and approves booking1
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/bookings')->assertOk()->assertSee($booking1->booking_no);
        $this->actingAs($admin)->post("/bookings/{$booking1->id}/approve")->assertSessionHas('success');

        $booking1->refresh();
        $booking2->refresh();
        $room->refresh();

        $this->assertSame('approved', $booking1->status);
        $this->assertNotNull($booking1->contract_id);
        $this->assertSame('occupied', $room->status);
        $this->assertTrue(Contract::where('id', $booking1->contract_id)->where('tenant_id', $newTenant->id)->exists());

        // Double-booking prevention: competing booking auto-rejected!
        $this->assertSame('rejected', $booking2->status);
    }
}

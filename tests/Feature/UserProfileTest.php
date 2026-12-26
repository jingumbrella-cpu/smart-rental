<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_staff_can_change_own_password_and_cannot_access_user_management(): void
    {
        $staff = User::where('role', 'staff')->firstOrFail();

        // Staff blocked from /users
        $this->actingAs($staff)->get('/users')->assertForbidden();

        // Staff can view /profile
        $this->actingAs($staff)->get('/profile')->assertOk();

        // Wrong current password fails
        $this->actingAs($staff)->put('/profile/password', [
            'current_password' => 'wrong-pass',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertSessionHasErrors('current_password');

        // Correct current password succeeds
        $this->actingAs($staff)->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertSessionHas('success');

        $staff->refresh();
        $this->assertTrue(Hash::check('NewSecret123', $staff->password));
    }

    public function test_admin_can_create_new_staff_user_and_cannot_deactivate_self(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/users')->assertOk();
        $this->actingAs($admin)->post('/users', [
            'name' => 'New Meter Staff',
            'email' => 'newstaff@smartrental.local',
            'phone' => '012 888 777',
            'role' => 'staff',
            'is_active' => '1',
            'password' => 'StaffPass123',
            'password_confirmation' => 'StaffPass123',
        ])->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'email' => 'newstaff@smartrental.local',
            'role' => 'staff',
            'is_active' => true,
        ]);

        // Self-deactivation guard
        $this->actingAs($admin)->post("/users/{$admin->id}/toggle-status")
            ->assertSessionHas('error');

        $admin->refresh();
        $this->assertTrue($admin->is_active);
    }
}

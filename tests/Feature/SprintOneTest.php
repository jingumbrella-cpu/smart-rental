<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SprintOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }

    public function test_admin_can_access_all_sprint_one_pages(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $tenant = Tenant::firstOrFail();
        $contract = Contract::firstOrFail();

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/buildings')->assertOk();
        $this->actingAs($admin)->get('/rooms')->assertOk();
        $this->actingAs($admin)->get('/tenants')->assertOk();
        $this->actingAs($admin)->get("/tenants/{$tenant->id}")->assertOk();
        $this->actingAs($admin)->get('/contracts')->assertOk();
        $this->actingAs($admin)->get("/contracts/{$contract->id}")->assertOk();
    }
}

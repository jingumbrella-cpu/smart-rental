<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_staff_and_admin_can_view_daily_and_monthly_reports(): void
    {
        $staff = User::where('role', 'staff')->firstOrFail();
        $month = now()->format('Y-m');
        $today = now()->toDateString();

        $this->actingAs($staff)->get("/reports/daily?date={$today}")->assertOk();
        $this->actingAs($staff)->get("/reports/monthly?month={$month}")->assertOk();
    }

    public function test_monthly_report_csv_export_downloads_successfully(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $month = now()->format('Y-m');

        $response = $this->actingAs($admin)->get("/reports/monthly/csv?month={$month}");
        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Invoice No', $response->streamedContent());
    }
}

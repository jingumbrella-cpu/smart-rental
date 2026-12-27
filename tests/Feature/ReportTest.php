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

    public function test_staff_and_admin_can_view_daily_monthly_and_yearly_reports(): void
    {
        $staff = User::where('role', 'staff')->firstOrFail();
        $month = now()->format('Y-m');
        $today = now()->toDateString();
        $year = now()->format('Y');

        $this->actingAs($staff)->get("/reports/daily?date={$today}")->assertOk();
        $this->actingAs($staff)->get("/reports/monthly?month={$month}")->assertOk();
        $this->actingAs($staff)->get("/reports/yearly?year={$year}")->assertOk();
    }

    public function test_report_csv_exports_download_successfully(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $today = now()->toDateString();
        $month = now()->format('Y-m');
        $year = now()->format('Y');

        $dailyCsv = $this->actingAs($admin)->get("/reports/daily/csv?date={$today}");
        $dailyCsv->assertOk();
        $dailyCsv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Daily Report Date', $dailyCsv->streamedContent());

        $monthlyCsv = $this->actingAs($admin)->get("/reports/monthly/csv?month={$month}");
        $monthlyCsv->assertOk();
        $monthlyCsv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Invoice No', $monthlyCsv->streamedContent());

        $yearlyCsv = $this->actingAs($admin)->get("/reports/yearly/csv?year={$year}");
        $yearlyCsv->assertOk();
        $yearlyCsv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString("TOTAL {$year}", $yearlyCsv->streamedContent());
    }

    public function test_report_pdf_exports_render_successfully(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $today = now()->toDateString();
        $month = now()->format('Y-m');
        $year = now()->format('Y');

        foreach ([
            "/reports/daily/pdf?date={$today}",
            "/reports/monthly/pdf?month={$month}",
            "/reports/yearly/pdf?year={$year}",
        ] as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertOk();
            $res->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
    }
}

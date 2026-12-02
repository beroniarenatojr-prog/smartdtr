<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Attendance;
use App\Models\Personnel;
use App\Models\PersonnelDailyStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSummaryChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_chart_uses_the_loaded_date_not_the_current_month(): void
    {
        $admin = AdminUser::create([
            'username' => 'dash-admin',
            'email' => 'dash-admin@example.test',
            'password' => 'Password123!',
            'role' => 'super_admin',
        ]);
        $person = Personnel::create([
            'name' => 'Aiza T Donor',
            'role' => 'Teacher',
            'employee_number' => 'EMP-DASH-1',
            'is_active' => true,
        ]);
        Attendance::create([
            'personnel_id' => $person->id,
            'date' => '2026-11-02',
            'time_in' => '07:30:00',
            'time_out' => '17:00:00',
            'status' => 'Present',
        ]);
        PersonnelDailyStatus::create([
            'personnel_id' => $person->id,
            'date' => now()->toDateString(),
            'status' => 'On Leave',
        ]);

        $html = $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard', ['date' => '2026-11-02']))
            ->assertOk()
            ->assertSee('Summary for November 2, 2026')
            ->getContent();

        $marker = 'id="dashboard-chart-data">';
        $this->assertNotFalse($start = strpos($html, $marker));
        $start += strlen($marker);
        $json = substr($html, $start, strpos($html, '</script>', $start) - $start);
        $payload = json_decode(trim($json), true);

        $this->assertSame(1, $payload['summary']['Present']);
        $this->assertSame(0, $payload['summary']['On Leave']);
    }
}

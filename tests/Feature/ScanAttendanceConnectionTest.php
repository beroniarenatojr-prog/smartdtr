<?php

namespace Tests\Feature;

use App\Models\AttendanceLog;
use App\Models\Personnel;
use App\Services\AttendanceService;
use App\Services\ReportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanAttendanceConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_scan_shows_as_present_and_on_the_who_timed_in_board(): void
    {
        $person = Personnel::create([
            'name' => 'Rogelio Aguinaldo Apalla Jr.',
            'role' => 'Employee',
            'is_active' => true,
        ]);

        $result = app(AttendanceService::class)->processScan([
            'personnel_id' => $person->id,
            'blink_detected' => true,
            'face_confidence' => 0.99,
            'date' => now('Asia/Manila')->toDateString(),
            'time' => '07:45:00',
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame('Present', $result['data']['status']);
        $this->assertSame('07:45:00', $result['data']['time_in']);

        $report = app(ReportExportService::class)->buildDailyReport(now('Asia/Manila')->toDateString());
        $this->assertSame(1, $report['counts']['Present']);

        $this->get(route('attendance.board'))
            ->assertOk()
            ->assertSee('Rogelio Aguinaldo Apalla Jr.')
            ->assertSee('Timed in')
            ->assertSee('7:45 AM');
    }

    public function test_scan_logs_still_count_as_present_when_attendance_times_are_missing(): void
    {
        $person = Personnel::create([
            'name' => 'Aiza T Donor',
            'role' => 'TCH II',
            'is_active' => true,
        ]);

        AttendanceLog::create([
            'personnel_id' => $person->id,
            'date' => now('Asia/Manila')->toDateString(),
            'time' => '08:10:00',
            'created_at' => now(),
        ]);

        $report = app(ReportExportService::class)->buildDailyReport(now('Asia/Manila')->toDateString());
        $this->assertSame(1, $report['counts']['Present']);

        $this->get(route('attendance.board'))
            ->assertOk()
            ->assertSee('Aiza T Donor')
            ->assertSee('8:10 AM');
    }

    public function test_admin_dashboard_no_longer_shows_the_personnel_list(): void
    {
        $admin = \App\Models\AdminUser::create([
            'username' => 'admin',
            'email' => 'admin@inhs.edu.ph',
            'password' => 'Admin@123',
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Present')
            ->assertDontSee('>Time In</th>', false)
            ->assertDontSee('>Time Out</th>', false);
    }
}

<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Attendance;
use App\Models\Personnel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DtrPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_print_a_dtr_without_a_download_action(): void
    {
        $admin = AdminUser::create([
            'username' => 'dtr-admin',
            'email' => 'dtr-admin@example.test',
            'password' => 'Password123!',
            'role' => 'super_admin',
        ]);
        $person = Personnel::create([
            'name' => 'Aiza T Donor',
            'role' => 'Teacher',
            'employee_number' => 'EMP-DTR-VIEW',
            'is_active' => true,
        ]);
        Attendance::create([
            'personnel_id' => $person->id,
            'date' => '2026-11-02',
            'time_in' => '07:30:00',
            'time_out' => '17:00:00',
            'status' => 'Present',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dtr.view', ['personnel_id' => $person->id, 'month' => '2026-11']))
            ->assertOk()
            ->assertSee('Print')
            ->assertSee('Aiza T Donor')
            ->assertSee('/admin/reports/dtr/file?personnel_id='.$person->id, false)
            ->assertDontSee('Download');

        $file = $this->actingAs($admin, 'admin')
            ->get(route('admin.dtr.file', ['personnel_id' => $person->id, 'month' => '2026-11']));

        $file->assertOk();
        $file->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline', (string) $file->headers->get('content-disposition'));
        $this->assertStringNotContainsString('attachment', (string) $file->headers->get('content-disposition'));
    }
}

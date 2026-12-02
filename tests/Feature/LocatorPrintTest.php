<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\LocatorRequest;
use App\Models\Personnel;
use App\Models\StaffUser;
use App\Services\TravelAuthorityWordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocatorPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_and_print_an_approved_locator_slip(): void
    {
        $staff = $this->employee('germilyn.locator@example.test', '00-301');
        $approved = $this->locator($staff, 'approved');
        $pending = $this->locator($staff, 'pending');

        $this->actingAs($staff, 'staff')
            ->get(route('staff.locator.print', $approved))
            ->assertRedirect(route('staff.locator.view', $approved));

        $this->actingAs($staff, 'staff')
            ->get(route('staff.locator.view', $approved))
            ->assertOk()
            ->assertSee('Locator Slip')
            ->assertSee(route('staff.locator.file', $approved), false);

        $file = $this->actingAs($staff, 'staff')
            ->get(route('staff.locator.file', $approved));

        $file->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $file->headers->get('content-type'));
        $this->assertStringContainsString('inline', (string) $file->headers->get('content-disposition'));
        $pdf = (string) file_get_contents($file->baseResponse->getFile()->getPathname());
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(10000, strlen($pdf));

        $slip = app(TravelAuthorityWordService::class)->presentation($approved);
        $this->assertSame('City of Ilagan', $slip['destination']);
        $this->assertSame('Division training', $slip['purpose']);
        $this->assertTrue($slip['officialBusiness']);
        $this->assertStringContainsString('ANGEL', $slip['name']);
        $this->assertNotNull($slip['seal']);

        $this->actingAs($staff, 'staff')
            ->get(route('staff.locator.view', $pending))
            ->assertForbidden();
    }

    public function test_admin_locator_queue_opens_the_same_preview(): void
    {
        $staff = $this->employee('admin.locator@example.test', '00-302');
        $approved = $this->locator($staff, 'approved');
        $admin = AdminUser::create([
            'username' => 'locator-hr',
            'email' => 'locator-hr@example.test',
            'password' => 'Password123!',
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.hr.locator-requests'))
            ->assertOk()
            ->assertSee('View & Print');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.hr.locator.print', $approved))
            ->assertRedirect(route('admin.hr.locator.view', $approved));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.hr.locator.view', $approved))
            ->assertOk()
            ->assertSee('Locator Slip');
    }

    protected function employee(string $email, string $employeeNumber): StaffUser
    {
        $personnel = Personnel::create([
            'name' => 'Germilyn C Angel',
            'role' => 'TCH III',
            'employee_number' => $employeeNumber,
        ]);

        return StaffUser::create([
            'personnel_id' => $personnel->id,
            'name' => 'Germilyn C Angel',
            'last_name' => 'Angel',
            'first_name' => 'Germilyn',
            'middle_name' => 'C',
            'email' => $email,
            'password' => 'Password123!',
            'role' => 'teacher',
            'status' => 'active',
        ]);
    }

    protected function locator(StaffUser $staff, string $status): LocatorRequest
    {
        return LocatorRequest::create([
            'staff_user_id' => $staff->id,
            'personnel_id' => $staff->personnel_id,
            'position_designation' => 'Teacher III',
            'date' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'time_out' => '08:00:00',
            'time_in_expected' => '17:00:00',
            'destination' => 'City of Ilagan',
            'purpose' => 'Division training',
            'nature' => 'Official Business',
            'status' => $status,
            'reviewed_at' => $status === 'approved' ? now() : null,
        ]);
    }
}

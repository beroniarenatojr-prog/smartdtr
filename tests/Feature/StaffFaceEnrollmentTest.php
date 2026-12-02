<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffFaceEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::hasTable('leave_requests') && ! Schema::hasTable('leave_requests_data')) {
            Schema::rename('leave_requests', 'leave_requests_data');
        }
    }

    public function test_employee_portal_does_not_offer_face_registration(): void
    {
        $personnel = Personnel::create([
            'name' => 'Phone Employee',
            'role' => 'Teacher I',
            'is_active' => true,
        ]);
        $staff = StaffUser::create([
            'personnel_id' => $personnel->id,
            'name' => 'Phone Employee',
            'email' => 'phone-employee@example.test',
            'password' => 'Password123!',
            'role' => 'employee',
            'status' => 'active',
        ]);

        $this->actingAs($staff, 'staff')
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertDontSee('Register My Face');

        $this->actingAs($staff, 'staff')
            ->get(route('staff.faces'))
            ->assertRedirect(route('staff.dashboard'));
    }

    public function test_employee_cannot_save_face_samples(): void
    {
        Storage::fake('faces');
        $personnel = Personnel::create([
            'name' => 'Phone Employee',
            'role' => 'Teacher I',
            'is_active' => true,
        ]);
        $staff = StaffUser::create([
            'personnel_id' => $personnel->id,
            'name' => 'Phone Employee',
            'email' => 'phone-employee@example.test',
            'password' => 'Password123!',
            'role' => 'employee',
            'status' => 'active',
        ]);

        $this->actingAs($staff, 'staff')
            ->post(route('staff.faces.store'), [
                'images' => [
                    UploadedFile::fake()->image('capture-1.jpg', 640, 480),
                    UploadedFile::fake()->image('capture-2.jpg', 640, 480),
                    UploadedFile::fake()->image('capture-3.jpg', 640, 480),
                ],
                'blink_verifications' => ['1', '1', '1'],
            ])
            ->assertRedirect(route('staff.dashboard'));

        $this->assertSame([], Storage::disk('faces')->allFiles());
    }
}

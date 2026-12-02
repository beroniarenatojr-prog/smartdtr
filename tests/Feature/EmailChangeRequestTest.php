<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\EmailChangeRequest;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailChangeRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_gmail_change_updates_the_login_email_immediately(): void
    {
        $staff = $this->makeStaff('old.mail@gmail.com');

        $this->actingAs($staff, 'staff')
            ->post(route('staff.profile.email.request'), [
                'new_email' => 'new.mail@gmail.com',
                'new_email_confirmation' => 'new.mail@gmail.com',
            ])
            ->assertRedirect(route('staff.profile'))
            ->assertSessionHas('success');

        $this->assertSame('new.mail@gmail.com', $staff->fresh()->email);
    }

    public function test_staff_can_change_gmail_while_an_older_request_is_still_pending(): void
    {
        $staff = $this->makeStaff('old.mail@gmail.com');

        $pending = EmailChangeRequest::create([
            'staff_user_id' => $staff->id,
            'current_email' => 'old.mail@gmail.com',
            'new_email' => 'first@gmail.com',
            'status' => 'pending',
        ]);

        $this->actingAs($staff, 'staff')
            ->post(route('staff.profile.email.request'), [
                'new_email' => 'second@gmail.com',
                'new_email_confirmation' => 'second@gmail.com',
            ])
            ->assertRedirect(route('staff.profile'));

        $this->assertSame('second@gmail.com', $staff->fresh()->email);
        $this->assertSame('cancelled', $pending->fresh()->status);
    }

    public function test_opening_profile_applies_a_gmail_change_that_was_waiting_for_approval(): void
    {
        $staff = $this->makeStaff('old.mail@gmail.com');
        EmailChangeRequest::create([
            'staff_user_id' => $staff->id,
            'current_email' => 'old.mail@gmail.com',
            'new_email' => 'waiting@gmail.com',
            'status' => 'pending',
        ]);

        $this->actingAs($staff, 'staff')
            ->get(route('staff.profile'))
            ->assertOk()
            ->assertSee('waiting@gmail.com');

        $this->assertSame('waiting@gmail.com', $staff->fresh()->email);
    }

    public function test_admin_gmail_change_page_is_removed(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.hr.email-changes'));
    }

    public function test_admin_can_change_their_own_gmail(): void
    {
        $admin = AdminUser::create([
            'username' => 'school-admin',
            'email' => 'old.admin@gmail.com',
            'password' => 'Password123!',
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('Change Gmail')
            ->assertSee('old.admin@gmail.com');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.profile.email'), [
                'new_email' => 'new.admin@gmail.com',
                'new_email_confirmation' => 'new.admin@gmail.com',
            ])
            ->assertRedirect(route('admin.profile'))
            ->assertSessionHas('success');

        $this->assertSame('new.admin@gmail.com', $admin->fresh()->email);
        $this->assertSame('school-admin', $admin->fresh()->username);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.profile.email'), [
                'new_email' => 'new.admin@gmail.com',
                'new_email_confirmation' => 'taken@gmail.com',
            ])
            ->assertSessionHasErrors('new_email');
    }

    public function test_admin_gmail_cannot_match_another_account(): void
    {
        $this->makeStaff('taken@gmail.com');
        $admin = AdminUser::create([
            'username' => 'school-admin',
            'email' => 'mine.admin@gmail.com',
            'password' => 'Password123!',
            'role' => 'hr_officer',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.profile.email'), [
                'new_email' => 'taken@gmail.com',
                'new_email_confirmation' => 'taken@gmail.com',
            ])
            ->assertSessionHasErrors('new_email');

        $this->assertSame('mine.admin@gmail.com', $admin->fresh()->email);
    }

    public function test_new_email_must_be_unique(): void
    {
        $this->makeStaff('taken@gmail.com');
        $staff = $this->makeStaff('mine@gmail.com', 'Other Person');

        $this->actingAs($staff, 'staff')
            ->post(route('staff.profile.email.request'), [
                'new_email' => 'taken@gmail.com',
                'new_email_confirmation' => 'taken@gmail.com',
            ])
            ->assertSessionHasErrors('new_email');

        $this->assertSame('mine@gmail.com', $staff->fresh()->email);
    }

    protected function makeStaff(string $email, string $name = 'Test Staff'): StaffUser
    {
        return StaffUser::create([
            'name' => $name,
            'last_name' => 'Staff',
            'first_name' => 'Test',
            'middle_name' => 'A',
            'email' => $email,
            'password' => 'Password123!',
            'role' => 'employee',
            'status' => 'active',
        ]);
    }
}

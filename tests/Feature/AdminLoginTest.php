<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lockout tests exceed the login rate limit; exercise lockout separately from throttle.
        $this->withoutMiddleware(ThrottleRequests::class);

        AdminUser::create([
            'username' => 'admin',
            'email' => 'admin@inhs.edu.ph',
            'password' => 'Admin@123',
            'role' => 'super_admin',
        ]);
    }

    public function test_admin_can_log_in_with_username(): void
    {
        $this->post(route('login'), ['username' => 'admin', 'password' => 'Admin@123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated('admin');
    }

    public function test_admin_can_log_in_with_email(): void
    {
        $this->post(route('login'), ['username' => ' admin@inhs.edu.ph ', 'password' => 'Admin@123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated('admin');
    }

    public function test_staff_can_sign_in_from_unified_login(): void
    {
        StaffUser::create([
            'name' => 'Test Employee',
            'last_name' => 'Employee',
            'first_name' => 'Test',
            'middle_name' => 'A',
            'email' => 'employee@gmail.com',
            'password' => 'Password123!',
            'role' => 'employee',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->post(route('login'), ['username' => 'employee@gmail.com', 'password' => 'Password123!'])
            ->assertRedirect(route('staff.dashboard'));

        $this->assertAuthenticated('staff');
        $this->assertGuest('admin');
    }

    public function test_pending_staff_cannot_sign_in(): void
    {
        StaffUser::create([
            'name' => 'Pending Staff',
            'last_name' => 'Staff',
            'first_name' => 'Pending',
            'middle_name' => 'A',
            'email' => 'pending@gmail.com',
            'password' => 'Password123!',
            'role' => 'employee',
            'status' => 'pending',
            'email_verified_at' => now(),
        ]);

        $this->from(route('login'))
            ->post(route('login'), ['username' => 'pending@gmail.com', 'password' => 'Password123!'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username']);

        $this->assertGuest('staff');
    }

    public function test_staff_login_page_redirects_to_unified_sign_in(): void
    {
        $this->get(route('staff.login'))->assertRedirect(route('login'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->from(route('login'))
            ->post(route('login'), ['username' => 'admin@inhs.edu.ph', 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => 'Invalid credentials.']);

        $this->assertGuest('admin');
    }

    public function test_five_wrong_passwords_lock_the_admin_for_24_hours(): void
    {
        $admin = AdminUser::query()->where('username', 'admin')->firstOrFail();

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->from(route('login'))
                ->post(route('login'), ['username' => 'admin', 'password' => 'wrong'])
                ->assertSessionHasErrors(['username' => 'Invalid credentials.']);
        }

        $this->assertSame(4, $admin->fresh()->failed_login_attempts);

        $this->from(route('login'))
            ->post(route('login'), ['username' => 'admin', 'password' => 'wrong'])
            ->assertSessionHasErrors('username');

        $admin->refresh();
        $this->assertNotNull($admin->locked_until);
        $this->assertTrue($admin->locked_until->greaterThan(now()->addHours(23)));

        $this->from(route('login'))
            ->post(route('login'), ['username' => 'admin', 'password' => 'Admin@123'])
            ->assertSessionHasErrors('username');

        $this->assertGuest('admin');
    }

    public function test_a_correct_password_clears_earlier_failures(): void
    {
        $this->from(route('login'))
            ->post(route('login'), ['username' => 'admin', 'password' => 'wrong']);

        $this->post(route('login'), ['username' => 'admin', 'password' => 'Admin@123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(0, AdminUser::query()->where('username', 'admin')->value('failed_login_attempts'));
    }

    public function test_five_wrong_passwords_lock_the_employee_for_24_hours(): void
    {
        $staff = StaffUser::create([
            'name' => 'Locked Employee',
            'last_name' => 'Employee',
            'first_name' => 'Locked',
            'middle_name' => 'A',
            'email' => 'locked@gmail.com',
            'password' => 'Password123!',
            'role' => 'employee',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login'), ['username' => 'locked@gmail.com', 'password' => 'wrong']);
        }

        $staff->refresh();
        $this->assertNotNull($staff->locked_until);

        $this->from(route('login'))
            ->post(route('login'), ['username' => 'locked@gmail.com', 'password' => 'Password123!'])
            ->assertSessionHasErrors('username');

        $this->assertGuest('staff');

        $staff->forceFill(['locked_until' => now()->subMinute()])->save();

        $this->post(route('login'), ['username' => 'locked@gmail.com', 'password' => 'Password123!'])
            ->assertRedirect(route('staff.dashboard'));

        $this->assertAuthenticated('staff');
        $this->assertNull($staff->fresh()->locked_until);
    }
}

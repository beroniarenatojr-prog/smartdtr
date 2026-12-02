<?php

namespace Tests\Feature;

use App\Mail\PasswordResetCodeMail;
use App\Models\AdminUser;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_links_to_forgot_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Forgot password?')
            ->assertSee(route('password.request'), false);
    }

    public function test_employee_can_reset_a_password_with_the_gmail_code(): void
    {
        Mail::fake();
        $staff = $this->employee('reset.me@gmail.com');
        $staff->forceFill([
            'failed_login_attempts' => 4,
            'locked_until' => now()->addHours(20),
        ])->save();

        $this->post(route('password.email.code'), ['email' => 'reset.me@gmail.com'])
            ->assertRedirect(route('password.code'));

        $code = null;
        Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return $mail->hasTo('reset.me@gmail.com');
        });

        $this->post(route('password.code.update'), [
            'email' => 'reset.me@gmail.com',
            'code' => $code,
            'password' => 'NewPassword1!',
            'password_confirmation' => 'NewPassword1!',
        ])->assertRedirect(route('login'));

        $staff->refresh();
        $this->assertTrue(Hash::check('NewPassword1!', $staff->password));
        $this->assertNull($staff->reset_token);
        $this->assertNull($staff->locked_until);
        $this->assertSame(0, $staff->failed_login_attempts);

        $this->post(route('login'), ['username' => 'reset.me@gmail.com', 'password' => 'NewPassword1!'])
            ->assertRedirect(route('staff.dashboard'));
    }

    public function test_admin_can_reset_a_password_with_the_gmail_code(): void
    {
        Mail::fake();
        AdminUser::create([
            'username' => 'school-admin',
            'email' => 'admin.reset@gmail.com',
            'password' => 'OldPassword1!',
            'role' => 'super_admin',
        ]);

        $this->post(route('password.email.code'), ['email' => 'admin.reset@gmail.com'])
            ->assertRedirect(route('password.code'));

        $code = null;
        Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $this->post(route('password.code.update'), [
            'email' => 'admin.reset@gmail.com',
            'code' => $code,
            'password' => 'NewPassword1!',
            'password_confirmation' => 'NewPassword1!',
        ])->assertRedirect(route('login'));

        $this->post(route('login'), ['username' => 'school-admin', 'password' => 'NewPassword1!'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_code_does_not_change_the_password(): void
    {
        Mail::fake();
        $staff = $this->employee('wrong.code@gmail.com');

        $this->post(route('password.email.code'), ['email' => 'wrong.code@gmail.com']);

        $this->from(route('password.code'))
            ->post(route('password.code.update'), [
                'email' => 'wrong.code@gmail.com',
                'code' => '000000',
                'password' => 'NewPassword1!',
                'password_confirmation' => 'NewPassword1!',
            ])
            ->assertSessionHasErrors('code');

        $this->assertTrue(Hash::check('Password123!', $staff->fresh()->password));
    }

    public function test_unknown_gmail_does_not_send_a_code(): void
    {
        Mail::fake();

        $this->post(route('password.email.code'), ['email' => 'nobody@gmail.com'])
            ->assertRedirect(route('password.code'));

        Mail::assertNothingSent();
    }

    protected function employee(string $email): StaffUser
    {
        return StaffUser::create([
            'name' => 'Reset Employee',
            'last_name' => 'Employee',
            'first_name' => 'Reset',
            'middle_name' => 'A',
            'email' => $email,
            'password' => 'Password123!',
            'role' => 'employee',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
    }
}

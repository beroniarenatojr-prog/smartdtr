<?php

namespace App\Http\Controllers;

use App\Models\AdminUser;
use App\Models\StaffUser;
use App\Rules\StrongPassword;
use App\Services\AuditLogService;
use App\Services\LoginLockoutService;
use App\Services\NotificationService;
use App\Services\PasswordResetCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLog,
        protected NotificationService $notifications,
        protected PasswordResetCodeService $resetCodes,
        protected LoginLockoutService $lockouts
    ) {}

    public function showRequest(): View
    {
        return view('auth.forgot-password');
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email:rfc|max:255',
        ]);

        return $this->issueCode($request, mb_strtolower(trim($validated['email'])), false);
    }

    public function showCode(Request $request): View
    {
        $email = old('email', $request->session()->get('password_reset_email', ''));

        return view('auth.reset-with-code', ['email' => $email]);
    }

    public function resendCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email:rfc|max:255',
        ]);

        return $this->issueCode($request, mb_strtolower(trim($validated['email'])), true);
    }

    public function resetWithCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email:rfc|max:255',
            'code' => 'required|string|size:6',
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ], [
            'code.size' => 'Enter the 6-digit code from your Gmail.',
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $user = $this->resetCodes->find($email);
        $attemptKey = 'password_reset_tries.'.sha1($email);

        if (! $user || ! $this->resetCodes->matches($user, $validated['code'])) {
            $tries = (int) $request->session()->get($attemptKey, 0) + 1;
            $request->session()->put($attemptKey, $tries);
            if ($user && $tries >= 5) {
                $user->forceFill([
                    'reset_token' => null,
                    'reset_token_expires_at' => null,
                ])->save();
                $request->session()->forget($attemptKey);

                return back()->withInput()->withErrors([
                    'code' => 'Too many incorrect codes. Request a new code.',
                ]);
            }

            return back()->withInput()->withErrors([
                'code' => 'That code is incorrect or expired.',
            ]);
        }

        $user->update([
            'password' => $validated['password'],
            'reset_token' => null,
            'reset_token_expires_at' => null,
        ]);
        $this->lockouts->clear($user);
        $request->session()->forget([$attemptKey, 'password_reset_email']);

        $this->auditLog->log('password.reset', 'Password reset with a Gmail code', $user);

        return redirect()->route('login')->with('success', 'Password updated. You may sign in now.');
    }

    protected function issueCode(Request $request, string $email, bool $resend): RedirectResponse
    {
        $user = $this->resetCodes->find($email);

        if ($user) {
            if (! $this->resetCodes->canResend($user)) {
                return back()->withInput()->withErrors([
                    'email' => 'Wait a minute before requesting another code.',
                ]);
            }

            try {
                $this->resetCodes->send($user);
            } catch (\Throwable $e) {
                report($e);

                return back()->withInput()->withErrors([
                    'email' => 'The code could not be sent. Try again in a moment.',
                ]);
            }
        }

        $request->session()->put('password_reset_email', $email);
        $request->session()->forget('password_reset_tries.'.sha1($email));

        $message = 'If that Gmail is registered, we sent a 6-digit code. Enter it to choose a new password.';

        return redirect()
            ->route('password.code')
            ->with('success', $resend ? 'If that Gmail is registered, we sent a new code.' : $message);
    }

    public function showForgot(string $guard): View
    {
        return view('auth.forgot-password', ['guard' => $guard]);
    }

    public function sendResetLink(Request $request, string $guard): RedirectResponse
    {
        $request->validate(['email' => 'required|email']);

        $user = $guard === 'admin'
            ? AdminUser::where('email', $request->email)->first()
            : StaffUser::where('email', $request->email)->first();

        if ($user) {
            $token = Str::random(64);
            $user->update([
                'reset_token' => hash('sha256', $token),
                'reset_token_expires_at' => now()->addHour(),
            ]);

            $route = $guard === 'admin' ? 'password.reset.admin' : 'password.reset.staff';
            $url = route($route, ['token' => $token, 'email' => $user->email]);

            $this->notifications->notifyAdmin(
                $guard === 'admin' ? $user : AdminUser::first(),
                'Password Reset',
                'Use this link to reset password: '.$url,
                $url
            );

            if ($guard === 'staff') {
                $this->notifications->notifyStaff($user, 'Password Reset', 'Use the link sent to your email to reset your password.', $url);
            }
        }

        return back()->with('success', 'If that email exists, a reset link has been sent.');
    }

    public function showReset(string $guard, Request $request): View
    {
        return view('auth.reset-password', [
            'guard' => $guard,
            'token' => $request->token,
            'email' => $request->email,
        ]);
    }

    public function reset(Request $request, string $guard): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ]);

        $user = $guard === 'admin'
            ? AdminUser::where('email', $request->email)->first()
            : StaffUser::where('email', $request->email)->first();

        if (! $user || ! $user->reset_token || ! $user->reset_token_expires_at?->isFuture()) {
            return back()->withErrors(['email' => 'Invalid or expired reset link.']);
        }

        if (! hash_equals($user->reset_token, hash('sha256', $request->token))) {
            return back()->withErrors(['email' => 'Invalid or expired reset link.']);
        }

        $user->update([
            'password' => $request->password,
            'reset_token' => null,
            'reset_token_expires_at' => null,
        ]);

        $this->auditLog->log('password.reset', 'Password reset via email link', $user);

        return redirect()->route('login')->with('success', 'Password updated. You may sign in now.');
    }

    public function showChangePassword(string $guard): View
    {
        return view('auth.change-password', compact('guard'));
    }

    public function changePassword(Request $request, string $guard): RedirectResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ]);

        if ($guard === 'admin') {
            $user = $this->adminUser();
            if (! Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'Current password is incorrect.']);
            }
            $user->update(['password' => $request->password]);
            $this->auditLog->log('password.changed', 'Password changed by user', $user);
        } else {
            /** @var StaffUser $user */
            $user = auth('staff')->user();
            abort_unless($user, 403);
            if (! Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'Current password is incorrect.']);
            }
            $user->update(['password' => $request->password]);
            $this->auditLog->log('password.changed', 'Password changed by user', $user);
        }

        return back()->with('success', 'Password updated successfully.');
    }
}

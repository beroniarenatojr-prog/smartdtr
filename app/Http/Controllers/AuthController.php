<?php

namespace App\Http\Controllers;

use App\Services\LoginLockoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        if (Auth::guard('staff')->check()) {
            return redirect()->route('staff.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = trim($validated['username']);
        $password = $validated['password'];
        $remember = $request->boolean('remember');
        $lockout = app(LoginLockoutService::class);

        // One Sign In page for both portals — do not advertise separate admin URLs.
        $admin = $lockout->findAdmin($login);
        if ($admin) {
            if ($message = $lockout->lockMessage($admin)) {
                return back()->withErrors(['username' => $message])->onlyInput('username');
            }

            if (! Hash::check($password, $admin->password)) {
                return back()->withErrors([
                    'username' => $lockout->recordFailure($admin) ?? 'Invalid credentials.',
                ])->onlyInput('username');
            }

            $lockout->clear($admin);
            Auth::guard('admin')->login($admin, $remember);
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        $staff = $lockout->findStaff($login);
        if ($staff) {
            if ($message = $lockout->lockMessage($staff)) {
                return back()->withErrors(['username' => $message])->onlyInput('username');
            }

            if (! Hash::check($password, $staff->password)) {
                return back()->withErrors([
                    'username' => $lockout->recordFailure($staff) ?? 'Invalid credentials.',
                ])->onlyInput('username');
            }

            $lockout->clear($staff);
            Auth::guard('staff')->login($staff, $remember);

            if (! $staff->hasVerifiedEmail()) {
                Auth::guard('staff')->logout();
                $request->session()->put('email_verification_email', $staff->email);

                return redirect()->route('staff.verify-email')
                    ->withErrors(['code' => 'Verify your email with the 6-digit code before signing in.']);
            }

            if (! $staff->isActive()) {
                Auth::guard('staff')->logout();
                $message = match ($staff->status) {
                    'pending' => 'Your account is pending HR approval.',
                    'rejected' => 'Your registration was not approved. Contact HR.',
                    'suspended' => 'Your account is suspended. Contact HR.',
                    default => 'Your account is not active.',
                };

                return back()->withErrors(['username' => $message])->onlyInput('username');
            }

            $request->session()->regenerate();

            return redirect()->intended(route('staff.dashboard'));
        }

        return back()->withErrors(['username' => 'Invalid credentials.'])->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

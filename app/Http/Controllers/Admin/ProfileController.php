<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\StaffUser;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {}

    public function show(): View
    {
        $admin = $this->adminUser();

        return view('admin.profile', compact('admin'));
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'new_email' => ['required', 'email:rfc', 'max:255', 'confirmed'],
            'new_email_confirmation' => ['required', 'email:rfc', 'max:255'],
        ], [
            'new_email.confirmed' => 'The new Gmail confirmation does not match.',
        ]);

        $admin = $this->adminUser();
        $newEmail = mb_strtolower(trim($validated['new_email']));
        $current = mb_strtolower(trim((string) $admin->email));

        try {
            if ($newEmail === $current) {
                throw new RuntimeException('Enter a different Gmail address from your current one.');
            }

            DB::transaction(function () use ($admin, $newEmail, $current): void {
                $locked = AdminUser::query()->lockForUpdate()->findOrFail($admin->id);

                if (AdminUser::query()->where('email', $newEmail)->where('id', '!=', $locked->id)->exists()
                    || StaffUser::query()->where('email', $newEmail)->exists()) {
                    throw new RuntimeException('That Gmail address is already used by another account.');
                }

                $locked->update(['email' => $newEmail]);

                $this->auditLog->log(
                    'admin_email.updated',
                    "{$locked->username} changed Gmail from {$current} to {$newEmail}",
                    $locked,
                    ['email' => $current],
                    ['email' => $newEmail]
                );
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['new_email' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('admin.profile')
            ->with('success', 'Your Gmail is updated. Use the new address the next time you sign in.');
    }
}

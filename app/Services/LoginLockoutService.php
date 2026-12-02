<?php

namespace App\Services;

use App\Models\AdminUser;
use App\Models\StaffUser;
use Illuminate\Database\Eloquent\Model;

class LoginLockoutService
{
    public const MAX_ATTEMPTS = 5;

    public const LOCK_HOURS = 24;

    public function findAdmin(string $login): ?AdminUser
    {
        $login = trim($login);
        if ($login === '') {
            return null;
        }

        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return AdminUser::query()->where('email', mb_strtolower($login))->first();
        }

        return AdminUser::query()->where('username', $login)->first();
    }

    public function findStaff(string $login): ?StaffUser
    {
        $login = mb_strtolower(trim($login));
        if ($login === '') {
            return null;
        }

        return StaffUser::query()->where('email', $login)->first();
    }

    public function lockMessage(Model $user): ?string
    {
        $until = $user->locked_until;
        if ($until === null || $until->isPast()) {
            return null;
        }

        $when = $until->timezone('Asia/Manila')->format('F j, Y g:i A');

        return 'This account is locked for 24 hours after 5 wrong passwords. You can sign in again after '.$when.'.';
    }

    public function recordFailure(Model $user): ?string
    {
        if ($message = $this->lockMessage($user)) {
            return $message;
        }

        $attempts = (int) $user->failed_login_attempts + 1;
        if ($attempts >= self::MAX_ATTEMPTS) {
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => now()->addHours(self::LOCK_HOURS),
            ])->save();

            return $this->lockMessage($user->fresh());
        }

        $user->forceFill(['failed_login_attempts' => $attempts])->save();

        return null;
    }

    public function clear(Model $user): void
    {
        if ((int) $user->failed_login_attempts === 0 && $user->locked_until === null) {
            return;
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();
    }
}

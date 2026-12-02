<?php

namespace App\Services;

use App\Mail\PasswordResetCodeMail;
use App\Models\AdminUser;
use App\Models\StaffUser;
use Illuminate\Support\Facades\Mail;

class PasswordResetCodeService
{
    public const CODE_TTL_MINUTES = 15;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public function find(string $email): AdminUser|StaffUser|null
    {
        $email = mb_strtolower(trim($email));
        if ($email === '') {
            return null;
        }

        return AdminUser::query()->whereRaw('LOWER(email) = ?', [$email])->first()
            ?? StaffUser::query()->whereRaw('LOWER(email) = ?', [$email])->first();
    }

    public function send(AdminUser|StaffUser $user): string
    {
        $code = (string) random_int(100000, 999999);
        $user->forceFill([
            'reset_token' => hash('sha256', $code),
            'reset_token_expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ])->save();

        $name = $user instanceof StaffUser
            ? ($user->first_name ?: $user->name)
            : $user->username;

        Mail::to($user->email)->send(new PasswordResetCodeMail($code, (string) $name));

        return $code;
    }

    public function canResend(AdminUser|StaffUser $user): bool
    {
        if (! $user->reset_token_expires_at) {
            return true;
        }

        $issuedAt = $user->reset_token_expires_at->copy()->subMinutes(self::CODE_TTL_MINUTES);

        return $issuedAt->lte(now()->subSeconds(self::RESEND_COOLDOWN_SECONDS));
    }

    public function matches(AdminUser|StaffUser $user, string $code): bool
    {
        $code = trim($code);
        if ($code === '' || ! $user->reset_token || ! $user->reset_token_expires_at) {
            return false;
        }

        if ($user->reset_token_expires_at->isPast()) {
            return false;
        }

        return hash_equals($user->reset_token, hash('sha256', $code));
    }
}

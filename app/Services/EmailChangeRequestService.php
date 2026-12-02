<?php

namespace App\Services;

use App\Models\EmailChangeRequest;
use App\Models\StaffUser;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EmailChangeRequestService
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {}

    public function request(StaffUser $staff, string $newEmail): StaffUser
    {
        $newEmail = mb_strtolower(trim($newEmail));
        $current = mb_strtolower(trim((string) $staff->email));

        if ($newEmail === $current) {
            throw new RuntimeException('Enter a different Gmail address from your current one.');
        }

        if (StaffUser::query()->where('email', $newEmail)->where('id', '!=', $staff->id)->exists()) {
            throw new RuntimeException('That Gmail address is already used by another account.');
        }

        $updated = DB::transaction(function () use ($staff, $newEmail) {
            $locked = StaffUser::query()->lockForUpdate()->findOrFail($staff->id);

            if (StaffUser::query()->where('email', $newEmail)->where('id', '!=', $locked->id)->exists()) {
                throw new RuntimeException('That Gmail address is already used by another account.');
            }

            $locked->update(['email' => $newEmail]);

            EmailChangeRequest::query()
                ->where('staff_user_id', $locked->id)
                ->pending()
                ->update([
                    'status' => 'cancelled',
                    'reviewed_at' => now(),
                    'admin_notes' => 'Closed because employees change their Gmail directly.',
                ]);

            return $locked->fresh();
        });

        $this->auditLog->log(
            'email_change.updated',
            "{$updated->name} changed Gmail from {$current} to {$newEmail}",
            $updated,
            ['email' => $current],
            ['email' => $newEmail]
        );

        return $updated;
    }
}

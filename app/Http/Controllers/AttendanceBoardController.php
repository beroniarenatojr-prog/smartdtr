<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\MedicalCertificate;
use App\Models\PersonalDataSheet;
use App\Models\Personnel;
use App\Models\StaffUser;
use App\Support\EmployeePortrait;
use Carbon\Carbon;
use Illuminate\View\View;

class AttendanceBoardController extends Controller
{
    public function __invoke(): View
    {
        $today = now('Asia/Manila')->toDateString();
        $people = Personnel::query()->active()->orderBy('name')->get();
        $ids = $people->pluck('id');

        $accounts = StaffUser::query()
            ->whereIn('personnel_id', $ids)
            ->orderByDesc('id')
            ->get()
            ->unique('personnel_id')
            ->keyBy('personnel_id');

        $recordedSex = [];
        foreach (PersonalDataSheet::query()->whereIn('personnel_id', $ids)->get(['personnel_id', 'details']) as $sheet) {
            $recordedSex[$sheet->personnel_id] = $sheet->details['sex'] ?? null;
        }
        foreach (MedicalCertificate::query()->whereIn('personnel_id', $ids)->get(['personnel_id', 'details']) as $certificate) {
            if (! filled($recordedSex[$certificate->personnel_id] ?? null)) {
                $recordedSex[$certificate->personnel_id] = $certificate->details['sex'] ?? null;
            }
        }

        $attendance = Attendance::query()
            ->whereIn('personnel_id', $ids)
            ->whereDate('date', $today)
            ->get()
            ->keyBy('personnel_id');

        $logs = AttendanceLog::query()
            ->whereIn('personnel_id', $ids)
            ->whereDate('date', $today)
            ->orderBy('time')
            ->get()
            ->groupBy('personnel_id');

        $cards = $people->map(function (Personnel $person) use ($accounts, $recordedSex, $attendance, $logs) {
            $staff = $accounts->get($person->id);
            $given = trim((string) ($staff->first_name ?? ''));
            $row = $attendance->get($person->id);
            $dayLogs = $logs->get($person->id, collect());
            $timeIn = $row?->time_in ?: ($dayLogs->isNotEmpty() ? $dayLogs->first()->time : null);
            $timeOut = $row?->time_out ?: ($dayLogs->isNotEmpty() ? $dayLogs->last()->time : null);
            $hasOut = filled($timeOut) && filled($timeIn) && (string) $timeOut !== (string) $timeIn;
            $sex = EmployeePortrait::sex($recordedSex[$person->id] ?? null, $given !== '' ? $given : $person->name);

            return [
                'name' => $person->name,
                'photo' => $staff && $staff->hasAvatar() ? $staff->avatarUrl() : null,
                'portrait' => asset('images/portrait-'.$sex.'.png'),
                'sex' => $sex,
                'timed_in' => filled($timeIn),
                'time_in' => filled($timeIn) ? Carbon::parse($timeIn)->format('g:i A') : null,
                'time_out' => $hasOut ? Carbon::parse($timeOut)->format('g:i A') : null,
            ];
        });

        return view('attendance-board', [
            'cards' => $cards,
            'today' => now('Asia/Manila')->format('F j, Y'),
            'timedInCount' => $cards->where('timed_in', true)->count(),
        ]);
    }
}

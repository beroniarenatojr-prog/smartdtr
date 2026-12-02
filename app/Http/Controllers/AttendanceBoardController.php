<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Personnel;
use App\Models\StaffUser;
use Carbon\Carbon;
use Illuminate\View\View;

class AttendanceBoardController extends Controller
{
    public function __invoke(): View
    {
        $today = now()->toDateString();
        $people = Personnel::query()->active()->orderBy('name')->get();
        $ids = $people->pluck('id');

        $photos = StaffUser::query()
            ->whereIn('personnel_id', $ids)
            ->whereNotNull('avatar_path')
            ->orderByDesc('id')
            ->get()
            ->unique('personnel_id')
            ->keyBy('personnel_id');

        $attendance = Attendance::query()
            ->whereIn('personnel_id', $ids)
            ->whereDate('date', $today)
            ->get()
            ->keyBy('personnel_id');

        $cards = $people->map(function (Personnel $person) use ($photos, $attendance) {
            $staff = $photos->get($person->id);
            $timeIn = $attendance->get($person->id)?->time_in;

            return [
                'name' => $person->name,
                'photo' => $staff && $staff->hasAvatar() ? $staff->avatarUrl() : null,
                'initials' => $this->initials($person->name),
                'timed_in' => filled($timeIn),
                'time_in' => filled($timeIn) ? Carbon::parse($timeIn)->format('g:i A') : null,
            ];
        });

        return view('attendance-board', [
            'cards' => $cards,
            'today' => now()->format('F j, Y'),
            'timedInCount' => $cards->where('timed_in', true)->count(),
        ]);
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }
}

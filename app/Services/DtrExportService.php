<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\DocumentSignatory;
use App\Models\Holiday;
use App\Models\LocatorRequest;
use App\Models\Personnel;
use App\Models\Schedule;
use App\Models\ScheduleOverride;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use setasign\Fpdi\Fpdi;
use DOMDocument;
use DOMXPath;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\Process\Process;

class DtrExportService
{
    /**
     * Left two Form 48 copies on landscape Folio (long bond). Copies 3–4 stay on the
     * sheet but are wiped so print uses only the left half of the page at original size.
     * Day 1 is row 12 (row = 11 + day).
     *
     * @var list<array<string, string>>
     */
    protected array $formCopies = [
        // Blank template: name on row 3, "(Name)" stays on row 4.
        [
            'name' => 'A3',
            'name_label' => 'A4',
            'month' => 'A5',
            'hours_line1' => 'A6',
            'hours_line2' => 'A7',
            'day' => 'A',
            'am_arrival' => 'B',
            'am_departure' => 'C',
            'pm_arrival' => 'D',
            'pm_departure' => 'E',
            'ot_arrival' => 'F',
            'ot_departure' => 'G',
            'signature_name' => 'A48',
            'verifier_name' => 'A50',
        ],
        [
            'name' => 'I3',
            'name_label' => 'I4',
            'month' => 'I5',
            'hours_line1' => 'I6',
            'hours_line2' => 'I7',
            'day' => 'I',
            'am_arrival' => 'J',
            'am_departure' => 'K',
            'pm_arrival' => 'L',
            'pm_departure' => 'M',
            'ot_arrival' => 'N',
            'ot_departure' => 'O',
            'signature_name' => 'I48',
            'verifier_name' => 'I50',
        ],
        [
            'name' => 'Q3',
            'name_label' => 'Q4',
            'month' => 'Q5',
            'day' => 'Q',
            'am_arrival' => 'R',
            'am_departure' => 'S',
            'pm_arrival' => 'T',
            'pm_departure' => 'U',
            'ot_arrival' => 'V',
            'ot_departure' => 'W',
            'signature_name' => 'Q48',
            'verifier_name' => 'Q50',
        ],
        [
            'name' => 'Y3',
            'name_label' => 'Y4',
            'month' => 'Y5',
            'day' => 'Y',
            'am_arrival' => 'Z',
            'am_departure' => 'AA',
            'pm_arrival' => 'AB',
            'pm_departure' => 'AC',
            'ot_arrival' => 'AD',
            'ot_departure' => 'AE',
            'signature_name' => 'Y48',
            'verifier_name' => 'Y50',
        ],
    ];

    protected int $dayRowOffset = 11;

    /**
     * Place the day's scans on Civil Service Form 48.
     * With no sessions, scans fill the columns in order, which is the office day.
     * With sessions, a morning class fills A.M., an afternoon class fills P.M.,
     * and a third shift fills the overtime columns. The form itself does not change.
     *
     * @param  array<int, string>  $times  H:i:s format
     * @param  list<array{start_time:string,end_time:string}>  $sessions
     * @return array{am_arrival:?string,am_departure:?string,pm_arrival:?string,pm_departure:?string,ot_arrival:?string,ot_departure:?string}
     */
    public function mapScansToDtr(array $times, array $sessions = []): array
    {
        $times = array_values(array_filter($times, fn ($time) => $time !== null && $time !== ''));
        if ($sessions === []) {
            return $this->mapScansInOrder($times);
        }

        $week = app(ScheduleWeekService::class);
        $buckets = ['am' => [], 'pm' => [], 'ot' => [], 'day' => []];
        foreach ($times as $time) {
            $session = $week->matchSession($time, $sessions);
            $column = $session
                ? $this->sessionColumn((string) $session['start_time'], (string) $session['end_time'])
                : 'day';
            $buckets[$column][] = $time;
        }

        if ($buckets['am'] === [] && $buckets['pm'] === [] && $buckets['ot'] === []) {
            return $this->mapScansInOrder($buckets['day']);
        }

        $result = array_fill_keys(
            ['am_arrival', 'am_departure', 'pm_arrival', 'pm_departure', 'ot_arrival', 'ot_departure'],
            null
        );
        $this->fillSessionPair($result, 'am', $buckets['am']);
        $this->fillSessionPair($result, 'pm', $buckets['pm']);
        $this->fillSessionPair($result, 'ot', $buckets['ot']);

        if ($buckets['day'] !== []) {
            foreach ($this->mapScansInOrder($buckets['day']) as $key => $value) {
                if ($result[$key] === null) {
                    $result[$key] = $value;
                }
            }
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $times
     * @return array{am_arrival:?string,am_departure:?string,pm_arrival:?string,pm_departure:?string,ot_arrival:?string,ot_departure:?string}
     */
    public function mapScansInOrder(array $times): array
    {
        $slots = ['am_arrival', 'am_departure', 'pm_arrival', 'pm_departure', 'ot_arrival', 'ot_departure'];
        $result = array_fill_keys($slots, null);
        $times = array_values($times);
        $count = count($times);

        if ($count === 0) {
            return $result;
        }

        $filled = min($count, 5);
        for ($i = 0; $i < $filled; $i++) {
            $result[$slots[$i]] = $times[$i];
        }

        if ($count >= 6) {
            $result['ot_departure'] = $times[$count - 1];
        }

        return $result;
    }

    public function sessionColumn(string $start, string $end): string
    {
        $startMinutes = app(ScheduleWeekService::class)->clockMinutes($start);
        $endMinutes = app(ScheduleWeekService::class)->clockMinutes($end);

        if ($startMinutes >= 17 * 60) {
            return 'ot';
        }

        if ($startMinutes >= 12 * 60) {
            return 'pm';
        }

        if ($endMinutes <= (12 * 60) + 30) {
            return 'am';
        }

        return 'day';
    }

    /**
     * @param  array{am_arrival:?string,am_departure:?string,pm_arrival:?string,pm_departure:?string,ot_arrival:?string,ot_departure:?string}  $result
     * @param  list<string>  $times
     */
    protected function fillSessionPair(array &$result, string $prefix, array $times): void
    {
        if ($times === []) {
            return;
        }

        $result[$prefix.'_arrival'] = $times[0];
        if (count($times) > 1) {
            $result[$prefix.'_departure'] = $times[count($times) - 1];
        }
    }

    public function formatDtrTime(?string $time): ?string
    {
        if (! $time) {
            return null;
        }

        $carbon = Carbon::parse($time);

        if ($carbon->format('H:i') === '12:00') {
            return '12:00 NN';
        }

        return $carbon->format('g:i A');
    }

    /**
     * Time columns are already labeled A.M., P.M., or Overtime, and they are only
     * about 31pt wide. "10:00 AM" spills into the next column, so the printed cell
     * keeps the clock time.
     */
    public function form48CellLabel(?string $value): string
    {
        $value = trim((string) $value);
        if (preg_match('/^(\d{1,2}:\d{2})\s*(AM|PM|NN)$/i', $value, $matches)) {
            return $matches[1];
        }

        return $value;
    }

    /**
     * Measured from the Excel-printed Form 48 sheet (points, origin top-left).
     *
     * @return list<array{nameCenter:float,nameWidth:float,monthX:float,monthWidth:float,timeX:float,timeWidth:float,sigCenter:float,sigWidth:float,verCenter:float,verWidth:float}>
     */
    public function form48Copies(): array
    {
        return [
            ['nameCenter' => 135.0, 'nameWidth' => 194.0, 'monthX' => 100.0, 'monthWidth' => 115.0, 'timeX' => 48.8, 'timeWidth' => 31.2, 'sigCenter' => 164.9, 'sigWidth' => 118.0, 'verCenter' => 135.0, 'verWidth' => 194.0],
            ['nameCenter' => 351.95, 'nameWidth' => 190.0, 'monthX' => 315.0, 'monthWidth' => 115.0, 'timeX' => 263.9, 'timeWidth' => 31.2, 'sigCenter' => 379.9, 'sigWidth' => 118.0, 'verCenter' => 351.95, 'verWidth' => 190.0],
            ['nameCenter' => 568.95, 'nameWidth' => 194.0, 'monthX' => 534.0, 'monthWidth' => 115.0, 'timeX' => 482.7, 'timeWidth' => 31.2, 'sigCenter' => 598.7, 'sigWidth' => 118.0, 'verCenter' => 568.95, 'verWidth' => 194.0],
            ['nameCenter' => 785.9, 'nameWidth' => 190.0, 'monthX' => 749.0, 'monthWidth' => 115.0, 'timeX' => 697.8, 'timeWidth' => 31.2, 'sigCenter' => 813.7, 'sigWidth' => 118.0, 'verCenter' => 785.9, 'verWidth' => 190.0],
        ];
    }

    /**
     * Use official attendance times when they differ from raw scans (manual correction).
     *
     * @param  \Illuminate\Support\Collection<int, AttendanceLog>  $dayLogs
     * @return list<string>
     */
    protected function timesForDtrDay($dayLogs, ?Attendance $attendance): array
    {
        $logTimes = $dayLogs->isNotEmpty() ? AttendanceService::dedupeScanTimes($dayLogs) : [];
        $attIn = $attendance?->time_in ? Carbon::parse($attendance->time_in)->format('H:i:s') : null;
        $attOut = $attendance?->time_out ? Carbon::parse($attendance->time_out)->format('H:i:s') : null;

        if (! $attIn && ! $attOut) {
            return $logTimes;
        }

        $logFirst = $logTimes[0] ?? null;
        $logLast = $logTimes === [] ? null : $logTimes[count($logTimes) - 1];

        if ($logTimes !== [] && $logFirst === $attIn && $logLast === $attOut) {
            return $logTimes;
        }

        $times = array_values(array_filter([$attIn, $attOut]));
        if (count($times) === 2 && $times[0] === $times[1]) {
            return [$times[0]];
        }

        return $times;
    }

    /**
     * @return array<int, array{am_arrival:?string,am_departure:?string,pm_arrival:?string,pm_departure:?string,label:?string}>
     */
    public function buildMonthlyDayMap(int $personnelId, string $month): array
    {
        return $this->buildMonthlyDayMaps([['id' => $personnelId]], $month)[$personnelId];
    }

    /**
     * One set of queries for every person, so a full-staff DTR finishes before the host times out.
     *
     * @param  iterable<int, mixed>  $people
     * @return array<int, array<int, array{am_arrival:?string,am_departure:?string,pm_arrival:?string,pm_departure:?string,ot_arrival:?string,ot_departure:?string,label:?string}>>
     */
    public function buildMonthlyDayMaps(iterable $people, string $month): array
    {
        $ids = [];
        foreach ($people as $person) {
            $id = (int) (is_array($person) ? $person['id'] : $person->id);
            $ids[$id] = $id;
        }
        $ids = array_values($ids);
        if ($ids === []) {
            return [];
        }

        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $daysInMonth = $start->daysInMonth;
        $from = $start->toDateString();
        $to = $end->toDateString();

        $holidays = [];
        if (class_exists(Holiday::class)) {
            try {
                $holidays = Holiday::query()
                    ->whereBetween('date', [$from, $to])
                    ->get()
                    ->keyBy(fn ($h) => Carbon::parse($h->date)->day)
                    ->all();
            } catch (\Throwable) {
                $holidays = [];
            }
        }

        $logsByPerson = AttendanceLog::whereIn('personnel_id', $ids)
            ->whereBetween('date', [$from, $to])
            ->orderBy('date')
            ->orderBy('time')
            ->get()
            ->groupBy('personnel_id')
            ->map(fn ($rows) => $rows->groupBy(fn ($log) => Carbon::parse($log->date)->day));

        $attendanceByPersonDate = Attendance::whereIn('personnel_id', $ids)
            ->whereBetween('date', [$from, $to])
            ->get()
            ->groupBy(fn ($attendance) => $attendance->personnel_id.'|'.Carbon::parse($attendance->date)->toDateString());

        $schedulesByPersonDay = Schedule::query()
            ->whereIn('personnel_id', $ids)
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn ($row) => $row->personnel_id.'|'.$row->day_of_week);

        $overridesByPersonDate = ScheduleOverride::query()
            ->whereIn('personnel_id', $ids)
            ->whereBetween('date', [$from, $to])
            ->get()
            ->keyBy(fn ($row) => $row->personnel_id.'|'.Carbon::parse($row->date)->toDateString());

        $locatorGroups = [];
        $locators = LocatorRequest::query()
            ->with('staffUser')
            ->where('status', 'approved')
            ->whereDate('date', '<=', $to)
            ->where(function ($query) use ($from) {
                $query->whereDate('date_to', '>=', $from)
                    ->orWhere(function ($query) use ($from) {
                        $query->whereNull('date_to')->whereDate('date', '>=', $from);
                    });
            })
            ->where(function ($query) use ($ids) {
                $query->whereIn('personnel_id', $ids)
                    ->orWhereHas('staffUser', fn ($staff) => $staff->whereIn('personnel_id', $ids));
            })
            ->get();

        foreach ($locators as $locator) {
            $coveredIds = array_filter([
                (int) $locator->personnel_id,
                (int) ($locator->staffUser->personnel_id ?? 0),
            ]);
            foreach (array_unique($coveredIds) as $coveredId) {
                if (! in_array($coveredId, $ids, true)) {
                    continue;
                }
                $locatorGroups[$coveredId][] = $locator;
            }
        }

        $maps = [];
        foreach ($ids as $personnelId) {
            $dayMap = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $label = null;
                if (isset($holidays[$d])) {
                    $name = strtoupper((string) ($holidays[$d]->name ?? 'HOLIDAY'));
                    $label = str_contains($name, 'HOLIDAY') ? $name : $name.' (HOLIDAY)';
                }

                $dayMap[$d] = [
                    'am_arrival' => null,
                    'am_departure' => null,
                    'pm_arrival' => null,
                    'pm_departure' => null,
                    'ot_arrival' => null,
                    'ot_departure' => null,
                    'label' => $label,
                ];
            }

            $logs = $logsByPerson->get($personnelId, collect());
            foreach ($dayMap as $day => $_) {
                $date = $start->copy()->day($day)->toDateString();
                $dayLogs = $logs->get($day, collect());
                $attendance = $attendanceByPersonDate->get($personnelId.'|'.$date)?->first();

                $times = $this->timesForDtrDay($dayLogs, $attendance);
                if ($times === []) {
                    continue;
                }

                $dateCarbon = $start->copy()->day($day);
                $override = $overridesByPersonDate->get($personnelId.'|'.$date);
                $sessions = [];
                if ($override && $override->override_type === 'Class' && $override->start_time && $override->end_time) {
                    $sessions = [[
                        'start_time' => (string) $override->start_time,
                        'end_time' => (string) $override->end_time,
                    ]];
                } elseif (! $override || $override->override_type !== 'Off-duty') {
                    $sessions = ($schedulesByPersonDay->get($personnelId.'|'.$dateCarbon->dayOfWeek) ?? collect())
                        ->map(fn ($row) => [
                            'start_time' => (string) $row->start_time,
                            'end_time' => (string) $row->end_time,
                        ])
                        ->all();
                }

                $mapped = $this->mapScansToDtr($times, $sessions);
                $dayMap[$day] = array_merge(
                    $dayMap[$day],
                    array_map(fn ($t) => $this->formatDtrTime($t), $mapped)
                );
                if ($dayMap[$day]['am_arrival'] || $dayMap[$day]['am_departure']
                    || $dayMap[$day]['pm_arrival'] || $dayMap[$day]['pm_departure']
                    || $dayMap[$day]['ot_arrival'] || $dayMap[$day]['ot_departure']) {
                    $dayMap[$day]['label'] = null;
                }
            }

            $this->applyApprovedLocatorMarks(
                $dayMap,
                $personnelId,
                $from,
                $to,
                collect($locatorGroups[$personnelId] ?? [])
            );
            $maps[$personnelId] = $dayMap;
        }

        return $maps;
    }

    /**
     * Official Business: keep existing AM or PM punches and mark the empty half as OB.
     *
     * @param  array<int, array{am_arrival:?string,am_departure:?string,pm_arrival:?string,pm_departure:?string,label:?string}>  $dayMap
     */
    protected function applyApprovedLocatorMarks(array &$dayMap, int $personnelId, string $from, string $to, $locators = null): void
    {
        if ($locators === null) {
            $locators = LocatorRequest::query()
                ->approvedCovering($personnelId, $from, $to)
                ->get();
        }

        if ($locators->isEmpty()) {
            return;
        }

        $covered = [];
        foreach ($locators as $locator) {
            foreach ($locator->inclusiveDateStrings() as $date) {
                if ($date >= $from && $date <= $to) {
                    $covered[$date] = true;
                }
            }
        }

        foreach ($dayMap as $day => $data) {
            $date = Carbon::parse($from)->day($day)->toDateString();
            if (! isset($covered[$date])) {
                continue;
            }

            $hasAm = $this->dayHasMorningPresence($data);
            $hasPm = $this->dayHasAfternoonPresence($data);

            if (! $hasAm && ! $hasPm) {
                if (empty($dayMap[$day]['label'])) {
                    $dayMap[$day]['label'] = 'OB';
                }

                continue;
            }

            if ($hasAm && ! $hasPm) {
                $dayMap[$day]['pm_arrival'] = $dayMap[$day]['pm_arrival'] ?: 'OB';

                continue;
            }

            if ($hasPm && ! $hasAm) {
                foreach (['am_arrival', 'am_departure'] as $key) {
                    $value = $dayMap[$day][$key] ?? null;
                    if (! $this->isAfternoonLabel($value)) {
                        continue;
                    }

                    if (empty($dayMap[$day]['pm_arrival'])) {
                        $dayMap[$day]['pm_arrival'] = $value;
                    } elseif (empty($dayMap[$day]['pm_departure'])) {
                        $dayMap[$day]['pm_departure'] = $value;
                    }

                    $dayMap[$day][$key] = null;
                }

                $dayMap[$day]['am_arrival'] = 'OB';
            }
        }
    }

    /**
     * @param  array{am_arrival:?string,am_departure:?string,pm_arrival:?string,pm_departure:?string,label:?string}  $data
     */
    protected function dayHasMorningPresence(array $data): bool
    {
        foreach (['am_arrival', 'am_departure', 'pm_arrival', 'pm_departure'] as $key) {
            if ($this->isMorningLabel($data[$key] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{am_arrival:?string,am_departure:?string,pm_arrival:?string,pm_departure:?string,label:?string}  $data
     */
    protected function dayHasAfternoonPresence(array $data): bool
    {
        foreach (['am_arrival', 'am_departure', 'pm_arrival', 'pm_departure'] as $key) {
            if ($this->isAfternoonLabel($data[$key] ?? null)) {
                return true;
            }
        }

        return false;
    }

    protected function isMorningLabel(?string $value): bool
    {
        if (! $value || $value === 'OB') {
            return false;
        }

        $upper = strtoupper($value);

        return str_contains($upper, 'AM') || str_contains($upper, 'NN');
    }

    protected function isAfternoonLabel(?string $value): bool
    {
        if (! $value || $value === 'OB') {
            return false;
        }

        return str_contains(strtoupper($value), 'PM');
    }

    public function resolveTemplatePath(): string
    {
        $configured = config('smartdtr.dtr_template_path', 'templates/dtr-blank-forms.xlsx');
        $candidates = [
            base_path('dtr-blank forms.xlsx'),
            base_path('dtr-blank-forms.xlsx'),
            storage_path('app/templates/dtr-blank-forms.xlsx'),
            storage_path('app/templates/dtr-blank forms.xlsx'),
            storage_path('app/'.$configured),
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && filesize($path) > 10000) {
                return $path;
            }
        }

        throw new RuntimeException('DTR template not found. Place dtr-blank forms.xlsx in the project root.');
    }

    public function generateExcel(Personnel $personnel, string $month): string
    {
        $templatePath = $this->resolveTemplatePath();
        $reader = IOFactory::createReader('Xlsx');
        if ($reader instanceof XlsxReader) {
            $reader->setEnableDrawingPassThrough(true);
        }
        $spreadsheet = $reader->load($templatePath);
        $monthCarbon = Carbon::parse($month.'-01');

        $sheet = $spreadsheet->getSheet(0);
        $sheet->setTitle('DTR');
        $this->fillBlankTemplateSheet($sheet, $personnel, $monthCarbon);

        for ($i = $spreadsheet->getSheetCount() - 1; $i >= 1; $i--) {
            $spreadsheet->removeSheetByIndex($i);
        }
        $spreadsheet->setActiveSheetIndex(0);

        $outputDir = storage_path('app/exports');
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $filename = sprintf(
            'DTR_%s_%s.xlsx',
            preg_replace('/[^A-Za-z0-9_\-]/', '_', $personnel->name),
            $monthCarbon->format('Y-m')
        );
        $outputPath = $outputDir.DIRECTORY_SEPARATOR.$filename;

        (new Xlsx($spreadsheet))->save($outputPath);

        return $outputPath;
    }

    /**
     * All-employee PDF. Each page holds two employees, two Form 48 copies each.
     */
    public function generateBulkPdf(string $month): string
    {
        @set_time_limit(600);
        @ini_set('memory_limit', '512M');

        $people = Personnel::active()->orderBy('name')->get();

        return $this->writeForm48Pdf($people, $month, $this->bulkPdfPath($month));
    }

    public function bulkPdfPath(string $month): string
    {
        return storage_path('app/exports/DTR_ALL_'.Carbon::parse($month.'-01')->format('Y-m').'.pdf');
    }

    public function officialPdfPath(Personnel $personnel, string $month): string
    {
        return storage_path('app/exports').DIRECTORY_SEPARATOR.sprintf(
            'DTR_%s_%s.pdf',
            preg_replace('/[^A-Za-z0-9_\-]/', '_', $personnel->name),
            Carbon::parse($month.'-01')->format('Y-m')
        );
    }

    /**
     * One employee, two Form 48 copies on the left. The right pair is left blank.
     */
    public function generateOfficialPdf(Personnel $personnel, string $month): string
    {
        return $this->writeForm48Pdf(collect([$personnel]), $month, $this->officialPdfPath($personnel, $month));
    }

    /**
     * Stamp names, the month, and the time grid onto the Excel-printed Form 48 page.
     *
     * @param  \Illuminate\Support\Collection<int, Personnel>  $people
     */
    public function writeForm48Pdf($people, string $month, string $pdfPath): string
    {
        if ($people->isEmpty()) {
            throw new RuntimeException('No active personnel found to export.');
        }

        $template = resource_path('templates/dtr-form-48.pdf');
        if (! is_file($template)) {
            throw new RuntimeException('Form 48 PDF template is missing.');
        }

        $monthCarbon = Carbon::parse($month.'-01');
        $monthValue = strtoupper($monthCarbon->format('F Y'));
        $daysInMonth = $monthCarbon->daysInMonth;
        $verifier = DocumentSignatory::resolve('dtr_verifier')
            ?? config('smartdtr.dtr_verifier_name', 'MARIE ROSE P. RAMOS');
        $dayMaps = $this->buildMonthlyDayMaps($people, $month);

        $outputDir = dirname($pdfPath);
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $pdf = new Fpdi('L', 'pt', [936, 612]);
        $pdf->SetAutoPageBreak(false);
        $pdf->setSourceFile($template);
        $background = $pdf->importPage(1);

        foreach ($people->values()->chunk(2) as $pair) {
            $pdf->AddPage('L', [936, 612]);
            $pdf->useTemplate($background, 0, 0, 936, 612);
            $employees = [];
            foreach ($pair as $person) {
                $employees[] = [
                    'name' => $person->name,
                    'dayMap' => $dayMaps[$person->id] ?? $dayMaps[(int) $person->id] ?? [],
                ];
            }
            $this->stampForm48Page($pdf, $employees, $monthValue, $verifier, $daysInMonth);
        }

        $pdf->Output('F', $pdfPath);

        if (! is_file($pdfPath)) {
            throw new RuntimeException('Failed to create the Form 48 PDF.');
        }

        return $pdfPath;
    }

    /**
     * Two copies of each employee. A page with one employee leaves the right pair blank.
     *
     * @param  list<array{name:string,dayMap:array<int, array<string, mixed>>}>  $employees
     */
    protected function stampForm48Page(Fpdi $pdf, array $employees, string $monthValue, string $verifier, int $daysInMonth): void
    {
        $copies = $this->form48Copies();

        if (count($employees) < 2) {
            $pdf->SetFillColor(255, 255, 255);
            $pdf->Rect(458, 8, 470, 596, 'F');
        }

        foreach ($employees as $index => $employee) {
            foreach (array_slice($copies, $index * 2, 2) as $copy) {
                $this->stampForm48Copy($pdf, $copy, $employee['name'], $monthValue, $verifier, $employee['dayMap'], $daysInMonth);
            }
        }
    }

    /**
     * @param  array{nameCenter:float,nameWidth:float,monthX:float,monthWidth:float,timeX:float,timeWidth:float,sigCenter:float,sigWidth:float,verCenter:float,verWidth:float}  $copy
     * @param  array<int, array<string, mixed>>  $dayMap
     */
    protected function stampForm48Copy(Fpdi $pdf, array $copy, string $name, string $monthValue, string $verifier, array $dayMap, int $daysInMonth): void
    {
        $timeWidth = $copy['timeWidth'];
        $dayBaseline = 135.3;
        $dayPitch = 12.0;

        $pdf->SetTextColor(0, 0, 0);
        $this->repaintForm48ColumnHeaders($pdf, $copy);
        $this->drawFittedOnForm($pdf, $copy['nameCenter'], 55.8, $name, $copy['nameWidth'], 'B', 8, 5.5);
        $this->drawFittedOnForm($pdf, $copy['verCenter'], 578.8, $verifier, $copy['verWidth'], 'B', 8, 5.5);
        $this->drawFittedOnForm($pdf, $copy['monthX'] + ($copy['monthWidth'] / 2), 74.3, $monthValue, $copy['monthWidth'], '', 7, 5.5);
        $this->drawFittedOnForm($pdf, $copy['sigCenter'], 551.8, $name, $copy['sigWidth'], '', 7, 5);

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $data = $dayMap[$day] ?? [];
            $baseline = $dayBaseline + (($day - 1) * $dayPitch);
            $slots = [
                $this->form48CellLabel($data['am_arrival'] ?? ''),
                $this->form48CellLabel($data['am_departure'] ?? ''),
                $this->form48CellLabel($data['pm_arrival'] ?? ''),
                $this->form48CellLabel($data['pm_departure'] ?? ''),
                $this->form48CellLabel($data['ot_arrival'] ?? ''),
                $this->form48CellLabel($data['ot_departure'] ?? ''),
            ];
            $hasPunches = implode('', $slots) !== '';
            if ($hasPunches) {
                foreach ($slots as $slot => $value) {
                    if ($value === '') {
                        continue;
                    }
                    $this->drawFittedOnForm(
                        $pdf,
                        $copy['timeX'] + ($timeWidth / 2) + ($slot * $timeWidth),
                        $baseline,
                        $value,
                        $timeWidth - 2,
                        '',
                        6.5,
                        4.5
                    );
                }

                continue;
            }

            $label = (string) ($data['label'] ?? '');
            if ($label !== '' && ! in_array($label, ['Saturday', 'Sunday'], true)) {
                $this->drawFittedOnForm(
                    $pdf,
                    $copy['timeX'] + (($timeWidth * 6) / 2),
                    $baseline,
                    $label,
                    ($timeWidth * 6) - 4,
                    '',
                    6,
                    4.5
                );
            }
        }
    }

    /**
     * The printed "Arrival" / "Departure" words cross the column rules. Cover that
     * band and write a size that stays inside each 31pt column.
     *
     * @param  array{timeX:float,timeWidth:float}  $copy
     */
    protected function repaintForm48ColumnHeaders(Fpdi $pdf, array $copy): void
    {
        $labels = ['Arrival', 'Departure', 'Arrival', 'Departure', 'Arrival', 'Departure'];
        $pdf->SetFillColor(255, 255, 255);
        foreach ($labels as $slot => $label) {
            $left = $copy['timeX'] + ($slot * $copy['timeWidth']);
            $pdf->Rect($left + 0.7, 110.2, $copy['timeWidth'] - 1.4, 8.2, 'F');
            $this->drawFittedOnForm(
                $pdf,
                $left + ($copy['timeWidth'] / 2),
                117.6,
                $label,
                $copy['timeWidth'] - 2,
                '',
                5.5,
                4
            );
        }
    }

    protected function drawFittedOnForm(
        Fpdi $pdf,
        float $centerX,
        float $baseline,
        string $text,
        float $maxWidth,
        string $style,
        float $size,
        float $minSize
    ): void {
        $text = trim($text);
        if ($text === '') {
            return;
        }

        $pdf->SetFont('Helvetica', $style, $size);
        while ($size > $minSize && $pdf->GetStringWidth($text) > $maxWidth) {
            $size -= 0.4;
            $pdf->SetFont('Helvetica', $style, $size);
        }

        $pdf->Text($centerX - ($pdf->GetStringWidth($text) / 2), $baseline, $text);
    }

    /**
     * Form 48 PDF on landscape long bond (13 in × 8.5 in).
     *
     * @param  \Illuminate\Support\Collection<int, Personnel>|null  $people
     * @param  'pair'|'copies'  $layout  pair = two employees per page; copies = two copies of each employee
     */
    public function generateBlankLayoutPdf(string $month, ?string $pdfPath = null, $people = null, string $layout = 'pair'): string
    {
        $people = $people ?? Personnel::active()->orderBy('name')->get();
        if ($people->isEmpty()) {
            throw new RuntimeException('No active personnel found to export.');
        }

        $monthCarbon = Carbon::parse($month.'-01');
        $monthLabel = 'For the month of '.strtoupper($monthCarbon->format('F Y'));
        $daysInMonth = $monthCarbon->daysInMonth;
        $verifier = DocumentSignatory::resolve('dtr_verifier')
            ?? config('smartdtr.dtr_verifier_name', 'MARIE ROSE P. RAMOS');

        $dayMaps = $this->buildMonthlyDayMaps($people, $month);

        $outputDir = storage_path('app/exports');
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $pdfPath ??= $outputDir.DIRECTORY_SEPARATOR.sprintf('DTR_ALL_%s.pdf', $monthCarbon->format('Y-m'));

        // One giant HTML document for every employee blows DomPDF's memory and
        // comes back as a 500. Render a few people at a time, then join the pages.
        $chunkPaths = [];
        $stamp = uniqid('dtr_', true);
        foreach ($people->values()->chunk(4) as $index => $chunk) {
            $records = [];
            foreach ($chunk as $person) {
                $records[] = [
                    'personnel' => $person,
                    'dayMap' => $dayMaps[$person->id] ?? $dayMaps[(int) $person->id] ?? [],
                    'regular' => $person->official_hours_regular ?: '7:30-11:30 / 1:00-5:00',
                    'saturday' => $person->official_hours_saturday ?: 'as required',
                ];
            }

            $chunkPath = $outputDir.DIRECTORY_SEPARATOR.sprintf('DTR_PART_%s_%d.pdf', $stamp, $index);
            $this->writeBlankLayoutChunk($records, $monthLabel, $daysInMonth, $verifier, $chunkPath, $layout);
            $chunkPaths[] = $chunkPath;
        }

        try {
            if (count($chunkPaths) === 1) {
                if (is_file($pdfPath)) {
                    @unlink($pdfPath);
                }
                if (! @rename($chunkPaths[0], $pdfPath)) {
                    if (! @copy($chunkPaths[0], $pdfPath)) {
                        throw new RuntimeException('Failed to create DTR PDF from blank template layout.');
                    }
                    @unlink($chunkPaths[0]);
                }
            } else {
                $this->mergePdfFiles($chunkPaths, $pdfPath);
            }
        } finally {
            foreach ($chunkPaths as $chunkPath) {
                if (is_file($chunkPath) && $chunkPath !== $pdfPath) {
                    @unlink($chunkPath);
                }
            }
        }

        if (! is_file($pdfPath)) {
            throw new RuntimeException('Failed to create DTR PDF from blank template layout.');
        }

        return $pdfPath;
    }

    /**
     * @param  list<array{personnel:mixed,dayMap:array,regular:string,saturday:string}>  $records
     */
    protected function writeBlankLayoutChunk(array $records, string $monthLabel, int $daysInMonth, string $verifier, string $chunkPath, string $layout = 'pair'): void
    {
        // 13 in × 8.5 in. Pass portrait so DomPDF does not swap the sides.
        $pdf = Pdf::loadView('reports.dtr-blank-pdf', [
            'records' => $records,
            'monthLabel' => $monthLabel,
            'daysInMonth' => $daysInMonth,
            'verifier' => $verifier,
            'layout' => $layout,
        ])->setPaper([0, 0, 936, 612], 'portrait');

        $pdf->save($chunkPath);
        unset($pdf);

        if (! is_file($chunkPath)) {
            throw new RuntimeException('Failed to create DTR PDF from blank template layout.');
        }
    }

    /**
     * @param  list<string>  $files
     */
    protected function mergePdfFiles(array $files, string $outputPath): void
    {
        $pdf = new Fpdi();
        foreach ($files as $file) {
            $pageCount = $pdf->setSourceFile($file);
            for ($page = 1; $page <= $pageCount; $page++) {
                $template = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($template);
                $width = $size['width'];
                $height = $size['height'];
                if ($width < $height) {
                    [$width, $height] = [$height, $width];
                }
                // Keep the joined pages landscape long bond. FPDF treats a wider
                // size as portrait and flips it when the orientation is L.
                $pdf->AddPage('L', [$width, $height]);
                $pdf->useTemplate($template, 0, 0, $width, $height);
            }
        }

        $pdf->Output('F', $outputPath);

        if (! is_file($outputPath)) {
            throw new RuntimeException('Failed to join the DTR pages into one PDF.');
        }
    }

    /**
     * @deprecated Use generateBlankLayoutPdf()
     */
    protected function generateBulkDomPdf(string $month, ?string $pdfPath = null): string
    {
        return $this->generateBlankLayoutPdf($month, $pdfPath);
    }

    /**
     * Build one workbook with a filled blank-template sheet per active employee.
     */
    public function generateBulkExcel(string $month, ?string $outputPath = null): string
    {
        $people = Personnel::active()->orderBy('name')->get();
        if ($people->isEmpty()) {
            throw new RuntimeException('No active personnel found to export.');
        }

        @set_time_limit(600);

        $templatePath = $this->resolveTemplatePath();
        $reader = IOFactory::createReader('Xlsx');
        if ($reader instanceof XlsxReader) {
            $reader->setEnableDrawingPassThrough(true);
        }
        $master = $reader->load($templatePath);
        $blank = $master->getSheet(0);
        $sheets = [$blank];
        for ($i = 1, $count = $people->count(); $i < $count; $i++) {
            $clone = clone $blank;
            // The blank file's only sheet is already named DTR. A clone keeps that
            // name, and Excel refuses a second sheet with the same title.
            $clone->setTitle('Copy '.$i);
            $master->addSheet($clone);
            $sheets[] = $clone;
        }

        $monthCarbon = Carbon::parse($month.'-01');
        $usedTitles = [];
        foreach ($people->values() as $index => $person) {
            $title = $this->uniqueSheetTitle($person, $usedTitles);
            $usedTitles[] = mb_strtolower($title);
            $sheets[$index]->setTitle($title);
            $this->fillBlankTemplateSheet($sheets[$index], $person, $monthCarbon);
        }

        $master->setActiveSheetIndex(0);

        $outputDir = storage_path('app/exports');
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $outputPath ??= $outputDir.DIRECTORY_SEPARATOR.sprintf(
            'DTR_ALL_%s.xlsx',
            Carbon::parse($month.'-01')->format('Y-m')
        );

        // Write via temp file then rename — avoids lock conflicts on a stable download name.
        $tempPath = $outputPath.'.'.uniqid('tmp_', true).'.xlsx';
        (new Xlsx($master))->save($tempPath);
        $master->disconnectWorksheets();

        if (is_file($outputPath)) {
            @unlink($outputPath);
        }
        if (! @rename($tempPath, $outputPath)) {
            @copy($tempPath, $outputPath);
            @unlink($tempPath);
        }

        if (! is_file($outputPath)) {
            throw new RuntimeException('Could not save bulk DTR workbook.');
        }

        return $outputPath;
    }

    /**
     * ZIP of individual official Excel DTRs (always works without Excel COM).
     */
    public function generateBulkExcelZip(string $month): string
    {
        $people = Personnel::active()->orderBy('name')->get();
        if ($people->isEmpty()) {
            throw new RuntimeException('No active personnel found to export.');
        }

        @set_time_limit(600);

        $outputDir = storage_path('app/exports');
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $zipPath = $outputDir.DIRECTORY_SEPARATOR.sprintf('DTR_ALL_%s.zip', Carbon::parse($month.'-01')->format('Y-m'));
        if (is_file($zipPath)) {
            @unlink($zipPath);
        }

        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create DTR ZIP archive.');
        }

        foreach ($people as $person) {
            $path = $this->generateExcel($person, $month);
            $zip->addFile($path, basename($path));
        }

        $zip->close();

        return $zipPath;
    }

    protected function excelPdfConversionAvailable(): bool
    {
        return PHP_OS_FAMILY === 'Windows' && is_file(base_path('scripts/excel-to-pdf.ps1'));
    }

    public function convertExcelToPdf(string $excelPath, ?string $pdfPath = null): string
    {
        $excelPath = realpath($excelPath) ?: $excelPath;
        if (! is_file($excelPath)) {
            throw new RuntimeException('Excel file not found for PDF conversion.');
        }

        $script = base_path('scripts/excel-to-pdf.ps1');
        if (! is_file($script)) {
            throw new RuntimeException('Excel-to-PDF script missing: '.$script);
        }

        $pdfPath ??= preg_replace('/\.xlsx$/i', '.pdf', $excelPath) ?: ($excelPath.'.pdf');
        $pdfDir = dirname($pdfPath);
        if (! is_dir($pdfDir)) {
            mkdir($pdfDir, 0755, true);
        }

        $process = new Process([
            'powershell',
            '-NoProfile',
            '-ExecutionPolicy', 'Bypass',
            '-File', $script,
            '-Source', $excelPath,
            '-Output', $pdfPath,
        ]);
        $process->setTimeout(600);
        $process->setWorkingDirectory(base_path());
        $process->run();

        $output = trim($process->getOutput().PHP_EOL.$process->getErrorOutput());
        if (! $process->isSuccessful() || ! is_file($pdfPath) || ! str_starts_with($output, 'OK')) {
            throw new RuntimeException(
                'Could not convert DTR Excel to PDF. Make sure Microsoft Excel is installed. '.$output
            );
        }

        return $pdfPath;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPdfData(Personnel $personnel, string $month): array
    {
        $monthCarbon = Carbon::parse($month.'-01');

        return [
            'personnel' => $personnel,
            'monthLabel' => 'For the month of '.strtoupper($monthCarbon->format('F Y')),
            'dayMap' => $this->buildMonthlyDayMap($personnel->id, $month),
            'daysInMonth' => $monthCarbon->daysInMonth,
            'verifier' => DocumentSignatory::resolve('dtr_verifier')
                ?? config('smartdtr.dtr_verifier_name', 'MARIE ROSE P. RAMOS'),
        ];
    }

    /**
     * @param  list<string>  $usedTitles
     */
    protected function uniqueSheetTitle(Personnel $personnel, array $usedTitles): string
    {
        $base = preg_replace('/[\\\\\/\?\*\[\]]+/', '', $personnel->name) ?: ('ID'.$personnel->id);
        $base = trim((string) $base);
        if ($base === '') {
            $base = 'ID'.$personnel->id;
        }
        $base = mb_substr($base, 0, 28);

        $title = $base;
        $n = 2;
        while (in_array(mb_strtolower($title), $usedTitles, true)) {
            $suffix = '_'.$n;
            $title = mb_substr($base, 0, 31 - strlen($suffix)).$suffix;
            $n++;
        }

        return $title;
    }

    protected function fillBlankTemplateSheet(Worksheet $sheet, Personnel $personnel, Carbon $monthCarbon): void
    {
        $monthLabel = 'For the month of '.strtoupper($monthCarbon->format('F Y'));

        $verifier = DocumentSignatory::resolve('dtr_verifier')
            ?? config('smartdtr.dtr_verifier_name', 'MARIE ROSE P. RAMOS');
        $dayMap = $this->buildMonthlyDayMap($personnel->id, $monthCarbon->format('Y-m'));
        $daysInMonth = $monthCarbon->daysInMonth;

        $templateLabels = [];
        $first = $this->formCopies[0];
        for ($day = 1; $day <= 31; $day++) {
            $row = $this->dayRowOffset + $day;
            $am = trim((string) $sheet->getCell($first['am_arrival'].$row)->getValue());
            $dep = trim((string) $sheet->getCell($first['am_departure'].$row)->getValue());
            if ($this->looksLikeDayLabel($am)) {
                $templateLabels[$day] = [
                    'am_arrival' => $am,
                    'am_departure' => $dep,
                ];
            }
        }

        foreach ($this->formCopies as $cols) {
            $sheet->setCellValue($cols['name'], $personnel->name);
            $sheet->getStyle($cols['name'])->getAlignment()->setHorizontal(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
            );
            $sheet->setCellValue($cols['name_label'], '(Name)');
            $sheet->setCellValue($cols['month'], $monthLabel);
            $sheet->setCellValue($cols['signature_name'], $personnel->name);
            $sheet->setCellValue($cols['verifier_name'], $verifier);

            for ($day = 1; $day <= 31; $day++) {
                $row = $this->dayRowOffset + $day;
                $sheet->setCellValue($cols['day'].$row, $day <= $daysInMonth ? $day : '');

                foreach (['am_arrival', 'am_departure', 'pm_arrival', 'pm_departure', 'ot_arrival', 'ot_departure'] as $key) {
                    $sheet->setCellValue($cols[$key].$row, '');
                }

                if ($day > $daysInMonth) {
                    continue;
                }

                $data = $dayMap[$day];
                $hasPunches = ! empty($data['am_arrival']) || ! empty($data['am_departure'])
                    || ! empty($data['pm_arrival']) || ! empty($data['pm_departure'])
                    || ! empty($data['ot_arrival']) || ! empty($data['ot_departure']);

                if ($hasPunches) {
                    $sheet->setCellValue($cols['am_arrival'].$row, $data['am_arrival'] ?? '');
                    $sheet->setCellValue($cols['am_departure'].$row, $data['am_departure'] ?? '');
                    $sheet->setCellValue($cols['pm_arrival'].$row, $data['pm_arrival'] ?? '');
                    $sheet->setCellValue($cols['pm_departure'].$row, $data['pm_departure'] ?? '');
                    $sheet->setCellValue($cols['ot_arrival'].$row, $data['ot_arrival'] ?? '');
                    $sheet->setCellValue($cols['ot_departure'].$row, $data['ot_departure'] ?? '');

                    continue;
                }

                if (isset($templateLabels[$day])) {
                    $sheet->setCellValue($cols['am_arrival'].$row, $templateLabels[$day]['am_arrival']);
                    $sheet->setCellValue($cols['am_departure'].$row, $templateLabels[$day]['am_departure']);

                    continue;
                }

                // Holidays only — never auto-write Saturday/Sunday labels.
                if (! empty($data['label'])) {
                    $sheet->setCellValue($cols['am_arrival'].$row, $data['label']);
                }
            }
        }
    }

    /**
     * Wipe copies 3–4 so they do not print. Keep those columns so Fit-to-page
     * stays at the original 4-up scale (left half used, right half blank).
     */
    protected function clearRightHalfOfBlankTemplate(Worksheet $sheet): void
    {
        $firstRightCol = 17; // Q
        $lastCol = 32; // AF

        foreach (array_keys($sheet->getMergeCells()) as $merged) {
            [$start, $end] = Coordinate::rangeBoundaries($merged);
            if ($end[0] < $firstRightCol) {
                continue;
            }

            $sheet->unmergeCells($merged);

            // Keep any merge that started on the left two copies.
            if ($start[0] < $firstRightCol) {
                $left = Coordinate::stringFromColumnIndex($start[0]).$start[1]
                    .':'.Coordinate::stringFromColumnIndex($firstRightCol - 1).$end[1];
                $sheet->mergeCells($left);
            }
        }

        for ($col = $firstRightCol; $col <= $lastCol; $col++) {
            $letter = Coordinate::stringFromColumnIndex($col);
            for ($row = 1; $row <= 51; $row++) {
                $cell = $sheet->getCell($letter.$row);
                $cell->setValue(null);
                $cell->setXfIndex(0);
            }
        }

        $sheet->getStyle('Q1:AF51')->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_NONE],
                'outline' => ['borderStyle' => Border::BORDER_NONE],
                'inside' => ['borderStyle' => Border::BORDER_NONE],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFFFF'],
            ],
            'font' => [
                'color' => ['rgb' => 'FFFFFF'],
                'underline' => false,
            ],
        ]);

        $this->stripRightHalfDrawings($sheet);
    }

    /**
     * Certification text and underline strokes live in drawingML textboxes/lines,
     * not cells. Drop any anchor that starts on copy 3 or 4 (column Q onward).
     */
    protected function stripRightHalfDrawings(Worksheet $sheet): void
    {
        $spreadsheet = $sheet->getParent();
        if ($spreadsheet === null) {
            return;
        }

        $data = $spreadsheet->getUnparsedLoadedData();
        $code = $sheet->getCodeName();
        $drawings = $data['sheets'][$code]['Drawings'] ?? [];
        if ($drawings === []) {
            return;
        }

        foreach ($drawings as $relId => $xml) {
            if (! is_string($xml) || $xml === '') {
                continue;
            }
            $data['sheets'][$code]['Drawings'][$relId] = $this->filterRightHalfDrawingXml($xml);
        }

        $spreadsheet->setUnparsedLoadedData($data);
    }

    /**
     * Drawing columns are 0-based (A=0). Q = 16 is the start of copy 3.
     */
    protected function filterRightHalfDrawingXml(string $xml): string
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = true;
        if (! @$dom->loadXML($xml)) {
            return $xml;
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('xdr', 'http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing');

        $anchors = $xpath->query('//xdr:twoCellAnchor | //xdr:oneCellAnchor | //xdr:absoluteAnchor');
        if ($anchors === false) {
            return $xml;
        }

        $remove = [];
        foreach ($anchors as $anchor) {
            $fromCol = $xpath->evaluate('number(xdr:from/xdr:col)', $anchor);
            if (is_numeric($fromCol) && (float) $fromCol >= 16) {
                $remove[] = $anchor;
            }
        }

        foreach ($remove as $node) {
            $node->parentNode?->removeChild($node);
        }

        $out = $dom->saveXML();

        return is_string($out) ? $out : $xml;
    }

    protected function applyBlankTemplatePrintSetup(Worksheet $sheet): void
    {
        $setup = $sheet->getPageSetup();
        $setup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $setup->setPaperSize(PageSetup::PAPERSIZE_FOLIO);
        $setup->setPrintArea('A1:AF51');
        $setup->setFitToPage(true);
        $setup->setFitToWidth(1);
        $setup->setFitToHeight(1);
        $setup->setHorizontalCentered(true);
        $setup->setVerticalCentered(true);

        $margins = $sheet->getPageMargins();
        $margins->setTop(0.25);
        $margins->setBottom(0.25);
        $margins->setLeft(0.25);
        $margins->setRight(0.25);
        $margins->setHeader(0);
        $margins->setFooter(0);
    }

    protected function looksLikeDayLabel(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        $upper = strtoupper($value);

        // Ignore weekend placeholders from the blank template — leave those cells empty for punches.
        if ($upper === 'SATURDAY'
            || $upper === 'SUNDAY'
            || str_starts_with($upper, 'SATURDAY ')
            || str_contains($upper, 'AS REQUIRED')) {
            return false;
        }

        return str_contains($upper, 'HOLIDAY')
            || preg_match('/^[A-Z0-9 \'\-]+\(.*\)$/', $upper) === 1;
    }

    protected function clearDayCells(Worksheet $sheet): void
    {
        foreach ($this->formCopies as $cols) {
            for ($day = 1; $day <= 31; $day++) {
                $row = $this->dayRowOffset + $day;
                foreach (['am_arrival', 'am_departure', 'pm_arrival', 'pm_departure', 'ot_arrival', 'ot_departure'] as $key) {
                    $sheet->setCellValue($cols[$key].$row, '');
                }
            }
        }
    }

    protected function writeMonthHeaderPlaceholders(Worksheet $sheet, Carbon $monthCarbon): void
    {
        $label = 'For the month of '.strtoupper($monthCarbon->format('F Y'));
        foreach ($this->formCopies as $cols) {
            $sheet->setCellValue($cols['month'], $label);
        }
    }

    protected function isBetween(string $time, string $start, string $end): bool
    {
        $t = Carbon::parse('2000-01-01 '.$time);
        $s = Carbon::parse('2000-01-01 '.$start);
        $e = Carbon::parse('2000-01-01 '.$end);

        return $t->betweenIncluded($s, $e);
    }
}

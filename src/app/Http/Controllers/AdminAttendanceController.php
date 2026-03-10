<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\AdminAttendanceUpdateRequest;

class AdminAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $targetDate = $request->query('date')
            ? Carbon::parse($request->query('date'))->startOfDay()
            : Carbon::today();

        $users = User::query()
            ->where('role', 'member')
            ->with(['attendances' => function ($query) use ($targetDate) {
                $query->whereDate('work_date', $targetDate->toDateString())
                    ->with('breaks');
            }])
            ->orderBy('id')
            ->get();

        return view('admin.attendance.list', [
            'users' => $users,
            'targetDate' => $targetDate,
            'prevDate' => $targetDate->copy()->subDay()->toDateString(),
            'nextDate' => $targetDate->copy()->addDay()->toDateString(),
        ]);
    }

    public function show(Request $request, string $date)
    {
        $userId = $request->query('user_id');

        abort_unless($userId, 404);

        $user = User::where('role', 'member')->findOrFail($userId);
        $targetDate = CarbonImmutable::createFromFormat('Y-m-d', $date);

        $attendance = Attendance::with(['breaks', 'correctionRequests.items'])
            ->where('user_id', $user->id)
            ->where('work_date', $targetDate->toDateString())
            ->first();

        $breaks = $attendance?->breaks?->values() ?? collect();
        $break1 = $breaks->get(0);
        $break2 = $breaks->get(1);

        $pendingRequest = null;
        $isPending = false;

        if ($attendance) {
            $pendingRequest = $attendance->correctionRequests
                ->where('status', 0)
                ->sortByDesc('created_at')
                ->first();

            $isPending = (bool) $pendingRequest;
        }

        $displayValues = [
            'clock_in_at' => optional($attendance?->clock_in_at)->format('H:i'),
            'clock_out_at' => optional($attendance?->clock_out_at)->format('H:i'),
            'break1_start_at' => optional(optional($break1)->break_start_at)->format('H:i'),
            'break1_end_at' => optional(optional($break1)->break_end_at)->format('H:i'),
            'break2_start_at' => optional(optional($break2)->break_start_at)->format('H:i'),
            'break2_end_at' => optional(optional($break2)->break_end_at)->format('H:i'),
            'note' => $attendance?->note ?? '',
        ];

        if ($pendingRequest) {
            foreach ($pendingRequest->items as $item) {
                $displayValues[$item->change_type] = $item->after_value;
            }

            $displayValues['note'] = $pendingRequest->reason ?? $displayValues['note'];
        }

        return view('admin.attendance.detail', [
            'user' => $user,
            'targetDate' => $targetDate,
            'attendance' => $attendance,
            'break1' => $break1,
            'break2' => $break2,
            'isPending' => $isPending,
            'pendingRequest' => $pendingRequest,
            'displayValues' => $displayValues,
        ]);
    }

    public function update(AdminAttendanceUpdateRequest $request, string $date)
    {
        $validated = $request->validated();

        $user = User::where('role', 'member')->findOrFail($validated['user_id']);
        $targetDate = CarbonImmutable::createFromFormat('Y-m-d', $date);

        DB::transaction(function () use ($validated, $user, $targetDate) {

            $attendance = Attendance::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'work_date' => $targetDate->toDateString(),
                ],
                [
                    'status' => 0,
                    'note' => null,
                    'clock_in_at' => null,
                    'clock_out_at' => null,
                ]
            );

            $attendance->clock_in_at = $this->combineDateAndTime($targetDate, $validated['clock_in_at'] ?? null);
            $attendance->clock_out_at = $this->combineDateAndTime($targetDate, $validated['clock_out_at'] ?? null);
            $attendance->note = $validated['note'];

            $attendance->status = $this->resolveStatus($attendance);

            $attendance->save();

            $existingBreaks = $attendance->breaks()->orderBy('break_start_at')->get()->values();

            $breakData = [
                [
                    'start' => $validated['break1_start_at'] ?? null,
                    'end' => $validated['break1_end_at'] ?? null,
                ],
                [
                    'start' => $validated['break2_start_at'] ?? null,
                    'end' => $validated['break2_end_at'] ?? null,
                ],
            ];

            foreach ($breakData as $index => $data) {

                $start = $this->combineDateAndTime($targetDate, $data['start']);
                $end = $this->combineDateAndTime($targetDate, $data['end']);

                $break = $existingBreaks->get($index);

                if (!$start && !$end) {

                    if ($break) {
                        $break->delete();
                    }

                    continue;
                }

                if (!$break) {
                    $break = new BreakTime();
                    $break->attendance_id = $attendance->id;
                }

                $break->break_start_at = $start;
                $break->break_end_at = $end;

                $break->save();
            }
        });

        return redirect()
            ->route('admin.attendance.show', [
                'date' => $targetDate->toDateString(),
                'user_id' => $user->id,
            ])
            ->with('status', '勤怠を修正しました。');
    }

    private function minutesToHHMM(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return sprintf('%02d:%02d', $hours, $mins);
    }

    public function staffMonthly(Request $request, int $id)
    {
        $staff = User::query()
            ->where('role', 'member')
            ->findOrFail($id);

        $monthParam = $request->query('month');

        $month = $monthParam
            ? CarbonImmutable::createFromFormat('Y-m', $monthParam)->startOfMonth()
            : CarbonImmutable::today()->startOfMonth();

        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $attendances = Attendance::where('user_id', $staff->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('work_date')
            ->get();

        $attendanceByDate = $attendances->keyBy(fn ($attendance) => $attendance->work_date->toDateString());

        $attendanceIds = $attendances->pluck('id')->all();

        $breaksByAttendance = BreakTime::whereIn('attendance_id', $attendanceIds)
            ->get()
            ->groupBy('attendance_id');

        $rows = [];

        for ($date = $start; $date <= $end; $date = $date->addDay()) {
            $dateKey = $date->toDateString();
            $attendance = $attendanceByDate->get($dateKey);

            $clockIn = $attendance?->clock_in_at?->format('H:i') ?? '';
            $clockOut = $attendance?->clock_out_at?->format('H:i') ?? '';

            $breakMinutes = 0;
            $totalMinutes = 0;

            if ($attendance) {
                $breaks = $breaksByAttendance->get($attendance->id, collect());

                $breakMinutes = $breaks->sum(function ($break) {
                    if (! $break->break_start_at || ! $break->break_end_at) {
                        return 0;
                    }

                    return $break->break_start_at->diffInMinutes($break->break_end_at);
                });

                if ($attendance->clock_in_at && $attendance->clock_out_at) {
                    $workMinutes = $attendance->clock_in_at->diffInMinutes($attendance->clock_out_at);
                    $totalMinutes = max(0, $workMinutes - $breakMinutes);
                }
            }

            $rows[] = [
                'date' => $date,
                'date_key' => $date->toDateString(),
                'attendance' => $attendance,
                'date_label' => $date->format('m/d') . '(' . ['日', '月', '火', '水', '木', '金', '土'][$date->dayOfWeek] . ')',
                'clock_in' => $clockIn,
                'clock_out' => $clockOut,
                'break' => $this->minutesToHHMM($breakMinutes),
                'total' => $this->minutesToHHMM($totalMinutes),
                'has_record' => (bool) $attendance,
            ];
        }

        return view('admin.staff.monthly', [
            'staff' => $staff,
            'month' => $month,
            'prevMonth' => $month->subMonth(),
            'nextMonth' => $month->addMonth(),
            'rows' => $rows,
        ]);
    }

    public function exportStaffMonthlyCsv(Request $request, int $id)
    {
        $staff = User::query()
            ->where('role', 'member')
            ->findOrFail($id);

        $monthParam = $request->query('month');

        $month = $monthParam
            ? CarbonImmutable::createFromFormat('Y-m', $monthParam)->startOfMonth()
            : CarbonImmutable::today()->startOfMonth();

        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $attendances = Attendance::where('user_id', $staff->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('work_date')
            ->get();

        $attendanceByDate = $attendances->keyBy(fn ($attendance) => $attendance->work_date->toDateString());

        $attendanceIds = $attendances->pluck('id')->all();

        $breaksByAttendance = BreakTime::whereIn('attendance_id', $attendanceIds)
            ->get()
            ->groupBy('attendance_id');

        $fileName = $staff->name . '_' . $month->format('Y_m') . '_attendance.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        return response()->streamDownload(function () use ($start, $end, $attendanceByDate, $breaksByAttendance) {
            $handle = fopen('php://output', 'w');

            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['日付', '出勤', '退勤', '休憩', '合計']);

            for ($date = $start; $date <= $end; $date = $date->addDay()) {
                $dateKey = $date->toDateString();
                $attendance = $attendanceByDate->get($dateKey);

                $clockIn = $attendance?->clock_in_at?->format('H:i') ?? '';
                $clockOut = $attendance?->clock_out_at?->format('H:i') ?? '';

                $breakMinutes = 0;
                $totalMinutes = 0;

                if ($attendance) {
                    $breaks = $breaksByAttendance->get($attendance->id, collect());

                    $breakMinutes = $breaks->sum(function ($break) {
                        if (! $break->break_start_at || ! $break->break_end_at) {
                            return 0;
                        }

                        return $break->break_start_at->diffInMinutes($break->break_end_at);
                    });

                    if ($attendance->clock_in_at && $attendance->clock_out_at) {
                        $workMinutes = $attendance->clock_in_at->diffInMinutes($attendance->clock_out_at);
                        $totalMinutes = max(0, $workMinutes - $breakMinutes);
                    }
                }

                fputcsv($handle, [
                    $date->format('Y/m/d'),
                    $clockIn,
                    $clockOut,
                    $this->minutesToHHMM($breakMinutes),
                    $this->minutesToHHMM($totalMinutes),
                ]);
            }

            fclose($handle);
        }, $fileName, $headers);
    }
}
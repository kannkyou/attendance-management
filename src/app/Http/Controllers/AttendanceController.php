<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\CarbonImmutable;
use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\CorrectionRequest;
use App\Models\CorrectionRequestItem;
use App\Http\Requests\AttendanceCorrectionRequest;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $today = CarbonImmutable::today();

        $attendance = Attendance::where('user_id', $user->id)
            ->where('work_date', $today->toDateString())
            ->first();

        $statusLabel = match ((int) ($attendance->status ?? 0)) {
            1 => '出勤中',
            2 => '休憩中',
            3 => '退勤済',
            default => '勤務外',
        };

        return view('staff.index', [
            'attendance' => $attendance,
            'statusLabel' => $statusLabel,
        ]);
    }

    public function clockIn(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $now = CarbonImmutable::now();
        $today = $now->toDateString();

        $attendance = Attendance::firstOrCreate(
            ['user_id' => $user->id, 'work_date' => $today],
            [
                'clock_in_at' => $now,
                'status' => 1,
                'note' => null,
            ]
        );

        if ($attendance->clock_in_at === null) {
            $attendance->clock_in_at = $now;
            $attendance->status = 1;
            $attendance->save();
        }

        return redirect()->route('attendance.index');
    }

    public function breakStart(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $now = CarbonImmutable::now();
        $today = $now->toDateString();

        DB::transaction(function () use ($user, $today, $now) {
            $attendance = Attendance::where('user_id', $user->id)
                ->where('work_date', $today)
                ->first();

            if (! $attendance) {
                return;
            }

            if ((int) $attendance->status !== 1) {
                return;
            }

            BreakTime::create([
                'attendance_id' => $attendance->id,
                'break_start_at' => $now,
            ]);

            $attendance->status = 2;
            $attendance->save();
        });

        return redirect()->route('attendance.index');
    }

    public function breakEnd(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $now = CarbonImmutable::now();
        $today = $now->toDateString();

        DB::transaction(function () use ($user, $today, $now) {
            $attendance = Attendance::where('user_id', $user->id)
                ->where('work_date', $today)
                ->first();

            if (! $attendance) {
                return;
            }

            if ((int) $attendance->status !== 2) {
                return;
            }

            $break = BreakTime::where('attendance_id', $attendance->id)
                ->whereNull('break_end_at')
                ->latest('break_start_at')
                ->first();

            if ($break) {
                $break->break_end_at = $now;
                $break->save();
            }

            $attendance->status = 1;
            $attendance->save();
        });

        return redirect()->route('attendance.index');
    }

    public function clockOut(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $now = CarbonImmutable::now();
        $today = $now->toDateString();

        DB::transaction(function () use ($user, $today, $now) {
            $attendance = Attendance::where('user_id', $user->id)
                ->where('work_date', $today)
                ->lockForUpdate()
                ->first();

            if (! $attendance) {
                return;
            }

            $status = (int) $attendance->status;

            if ($status === 0 || $status === 3) {
                return;
            }

            if ($attendance->clock_out_at === null) {
                $attendance->clock_out_at = $now;
            }

            $attendance->status = 3;
            $attendance->save();
        });

        return redirect()->route('attendance.index');
    }

    public function list(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $monthParam = $request->query('month');
        $month = $monthParam
            ? CarbonImmutable::createFromFormat('Y-m', $monthParam)->startOfMonth()
            : CarbonImmutable::today()->startOfMonth();

        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $attendances = Attendance::where('user_id', $user->id)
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

        return view('staff.monthly', [
            'month' => $month,
            'prevMonth' => $month->subMonth(),
            'nextMonth' => $month->addMonth(),
            'rows' => $rows,
        ]);
    }

    private function minutesToHHMM(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return sprintf('%02d:%02d', $hours, $mins);
    }

    public function show(Request $request, string $date)
    {
        $user = $request->user();
        abort_unless($user, 401);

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

        return view('staff.detail', [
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

    public function storeCorrectionRequest(AttendanceCorrectionRequest $request, string $date)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $targetDate = CarbonImmutable::createFromFormat('Y-m-d', $date);

        $attendance = Attendance::firstOrCreate(
            [
                'user_id' => $user->id,
                'work_date' => $targetDate->toDateString(),
            ],
            [
                'clock_in_at' => null,
                'clock_out_at' => null,
                'note' => null,
                'status' => 0,
            ]
        );

        $attendance->load('breaks');

        $hasPending = CorrectionRequest::where('attendance_id', $attendance->id)
            ->where('status', 0)
            ->exists();

        if ($hasPending) {
            return back()->withErrors([
                'pending' => '承認待ちのため修正はできません。',
            ])->withInput();
        }

        $breaks = $attendance->breaks->values();
        $break1 = $breaks->get(0);
        $break2 = $breaks->get(1);

        $validated = $request->validated();

        $changes = [
            'clock_in_at' => [
                'before' => optional($attendance->clock_in_at)->format('H:i'),
                'after' => $validated['clock_in_at'] ?? null,
            ],
            'clock_out_at' => [
                'before' => optional($attendance->clock_out_at)->format('H:i'),
                'after' => $validated['clock_out_at'] ?? null,
            ],
            'break1_start_at' => [
                'before' => optional(optional($break1)->break_start_at)->format('H:i'),
                'after' => $validated['break1_start_at'] ?? null,
            ],
            'break1_end_at' => [
                'before' => optional(optional($break1)->break_end_at)->format('H:i'),
                'after' => $validated['break1_end_at'] ?? null,
            ],
            'break2_start_at' => [
                'before' => optional(optional($break2)->break_start_at)->format('H:i'),
                'after' => $validated['break2_start_at'] ?? null,
            ],
            'break2_end_at' => [
                'before' => optional(optional($break2)->break_end_at)->format('H:i'),
                'after' => $validated['break2_end_at'] ?? null,
            ],
            'note' => [
                'before' => $attendance->note,
                'after' => $validated['note'] ?? null,
            ],
        ];

        $changedItems = collect($changes)->filter(function ($change) {
            return (string) ($change['before'] ?? '') !== (string) ($change['after'] ?? '');
        });

        if ($changedItems->isEmpty()) {
            return back()->withErrors([
                'no_change' => '修正内容がありません。',
            ])->withInput();
        }

        DB::transaction(function () use ($attendance, $user, $validated, $changedItems) {
            $correctionRequest = CorrectionRequest::create([
                'attendance_id' => $attendance->id,
                'request_user' => $user->id,
                'status' => 0,
                'reason' => $validated['note'],
                'approved_by' => null,
                'approved_at' => null,
            ]);

            foreach ($changedItems as $changeType => $change) {
                CorrectionRequestItem::create([
                    'request_id' => $correctionRequest->id,
                    'change_type' => $changeType,
                    'before_value' => $change['before'],
                    'after_value' => $change['after'],
                ]);
            }
        });

        return redirect()
            ->route('attendance.show', ['date' => $targetDate->toDateString()])
            ->with('status', '修正申請を送信しました。');
    }
}
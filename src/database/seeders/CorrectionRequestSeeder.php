<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\CorrectionRequest;
use App\Models\CorrectionRequestItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CorrectionRequestSeeder extends Seeder
{
    public function run(): void
    {
        $staffs = User::query()
            ->where('role', 'member')
            ->get();

        $admin = User::query()
            ->where('role', 'admin')
            ->first();

        foreach ($staffs as $staff) {
            $attendances = Attendance::query()
                ->where('user_id', $staff->id)
                ->orderByDesc('work_date')
                ->take(4)
                ->get();

            if ($attendances->count() < 4) {
                continue;
            }

            $pendingAttendances = $attendances->take(3);
            $approvedAttendance = $attendances->last();

            foreach ($pendingAttendances as $index => $attendance) {
                $this->createPendingRequest($attendance, $staff->id, $index);
            }

            $this->createApprovedRequest($approvedAttendance, $staff->id, $admin?->id);
        }
    }

    private function createPendingRequest(Attendance $attendance, int $requestUserId, int $index): void
    {
        $request = CorrectionRequest::updateOrCreate(
            [
                'attendance_id' => $attendance->id,
                'request_user' => $requestUserId,
                'status' => 0,
                'reason' => '打刻漏れ修正申請 ' . ($index + 1),
            ],
            [
                'approved_by' => null,
                'approved_at' => null,
            ]
        );

        $this->syncRequestItems($request, [
            'clock_in_at' => [
                'before' => optional($attendance->clock_in_at)->format('H:i'),
                'after' => optional($attendance->clock_in_at)?->copy()->subMinutes(15)->format('H:i'),
            ],
            'clock_out_at' => [
                'before' => optional($attendance->clock_out_at)->format('H:i'),
                'after' => optional($attendance->clock_out_at)?->copy()->addMinutes(10)->format('H:i'),
            ],
            'note' => [
                'before' => $attendance->note,
                'after' => '電車遅延のため修正申請',
            ],
        ]);
    }

    private function createApprovedRequest(Attendance $attendance, int $requestUserId, ?int $approvedBy): void
    {
        DB::transaction(function () use ($attendance, $requestUserId, $approvedBy) {
            $breaks = $attendance->breaks()->orderBy('break_start_at')->get()->values();
            $break1 = $breaks->get(0);

            $approvedClockIn = optional($attendance->clock_in_at)?->copy()->subMinutes(10);
            $approvedClockOut = optional($attendance->clock_out_at)?->copy()->addMinutes(15);
            $approvedBreakStart = $break1?->break_start_at?->copy()->addMinutes(5);
            $approvedBreakEnd = $break1?->break_end_at?->copy()->addMinutes(5);

            $request = CorrectionRequest::updateOrCreate(
                [
                    'attendance_id' => $attendance->id,
                    'request_user' => $requestUserId,
                    'status' => 1,
                    'reason' => '承認済み修正申請',
                ],
                [
                    'approved_by' => $approvedBy,
                    'approved_at' => now(),
                ]
            );

            $this->syncRequestItems($request, [
                'clock_in_at' => [
                    'before' => optional($attendance->clock_in_at)->format('H:i'),
                    'after' => optional($approvedClockIn)->format('H:i'),
                ],
                'clock_out_at' => [
                    'before' => optional($attendance->clock_out_at)->format('H:i'),
                    'after' => optional($approvedClockOut)->format('H:i'),
                ],
                'break1_start_at' => [
                    'before' => optional($break1?->break_start_at)->format('H:i'),
                    'after' => optional($approvedBreakStart)->format('H:i'),
                ],
                'break1_end_at' => [
                    'before' => optional($break1?->break_end_at)->format('H:i'),
                    'after' => optional($approvedBreakEnd)->format('H:i'),
                ],
                'note' => [
                    'before' => $attendance->note,
                    'after' => '承認済み',
                ],
            ]);

            $attendance->clock_in_at = $approvedClockIn;
            $attendance->clock_out_at = $approvedClockOut;
            $attendance->note = '承認済み';
            $attendance->status = 3;
            $attendance->save();

            if ($break1) {
                $break1->break_start_at = $approvedBreakStart;
                $break1->break_end_at = $approvedBreakEnd;
                $break1->save();
            } else {
                BreakTime::create([
                    'attendance_id' => $attendance->id,
                    'break_start_at' => Carbon::parse($attendance->work_date)->setTime(12, 5),
                    'break_end_at' => Carbon::parse($attendance->work_date)->setTime(13, 5),
                ]);
            }
        });
    }

    private function syncRequestItems(CorrectionRequest $request, array $items): void
    {
        foreach ($items as $changeType => $values) {
            CorrectionRequestItem::updateOrCreate(
                [
                    'request_id' => $request->id,
                    'change_type' => $changeType,
                ],
                [
                    'before_value' => $values['before'],
                    'after_value' => $values['after'],
                ]
            );
        }
    }
}
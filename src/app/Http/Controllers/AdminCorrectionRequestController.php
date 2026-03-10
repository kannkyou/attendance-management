<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\CorrectionRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminCorrectionRequestController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'waiting');

        $query = CorrectionRequest::query()
            ->with([
                'attendance.user',
            ]);

        if ($tab === 'approved') {
            $query->where('status', 1);
        } else {
            $tab = 'waiting';
            $query->where('status', 0);
        }

        $requests = $query
            ->orderByDesc('created_at')
            ->paginate(10)
            ->appends([
                'tab' => $tab,
            ]);

        return view('admin.correction_request.list', [
            'requests' => $requests,
            'tab' => $tab,
        ]);
    }

    public function show(int $id)
    {
        $correctionRequest = CorrectionRequest::with([
            'attendance.user',
            'attendance.breaks',
            'items',
        ])->findOrFail($id);

        $attendance = $correctionRequest->attendance;
        $user = $attendance->user;
        $targetDate = CarbonImmutable::parse($attendance->work_date);

        $breaks = $attendance->breaks->values();
        $break1 = $breaks->get(0);
        $break2 = $breaks->get(1);

        $displayValues = [
            'clock_in_at' => optional($attendance->clock_in_at)->format('H:i'),
            'clock_out_at' => optional($attendance->clock_out_at)->format('H:i'),
            'break1_start_at' => optional(optional($break1)->break_start_at)->format('H:i'),
            'break1_end_at' => optional(optional($break1)->break_end_at)->format('H:i'),
            'break2_start_at' => optional(optional($break2)->break_start_at)->format('H:i'),
            'break2_end_at' => optional(optional($break2)->break_end_at)->format('H:i'),
            'note' => $attendance->note ?? '',
        ];

        foreach ($correctionRequest->items as $item) {
            $displayValues[$item->change_type] = $item->after_value;
        }

        $displayValues['note'] = $correctionRequest->reason ?? $displayValues['note'];

        return view('admin.correction_request.show', [
            'correctionRequest' => $correctionRequest,
            'attendance' => $attendance,
            'user' => $user,
            'targetDate' => $targetDate,
            'displayValues' => $displayValues,
            'isApproved' => (int) $correctionRequest->status === 1,
        ]);
    }

    public function approve(Request $request, int $id)
    {
        $admin = $request->user();

        $correctionRequest = CorrectionRequest::with([
            'attendance.breaks',
            'items',
        ])->findOrFail($id);

        if ((int) $correctionRequest->status !== 0) {
            return redirect()
                ->route('admin.correction_request.show', ['id' => $correctionRequest->id])
                ->with('status', 'この申請はすでに処理済みです。');
        }

        DB::transaction(function () use ($correctionRequest, $admin) {
            $attendance = $correctionRequest->attendance;
            $targetDate = CarbonImmutable::parse($attendance->work_date);

            $breaks = $attendance->breaks()->orderBy('break_start_at')->get()->values();
            $break1 = $breaks->get(0);
            $break2 = $breaks->get(1);

            foreach ($correctionRequest->items as $item) {
                switch ($item->change_type) {
                    case 'clock_in_at':
                        $attendance->clock_in_at = $this->combineDateAndTime($targetDate, $item->after_value);
                        break;

                    case 'clock_out_at':
                        $attendance->clock_out_at = $this->combineDateAndTime($targetDate, $item->after_value);
                        break;

                    case 'note':
                        $attendance->note = $item->after_value;
                        break;

                    case 'break1_start_at':
                    case 'break1_end_at':
                        if (! $break1) {
                            $break1 = new BreakTime();
                            $break1->attendance_id = $attendance->id;
                        }

                        if ($item->change_type === 'break1_start_at') {
                            $break1->break_start_at = $this->combineDateAndTime($targetDate, $item->after_value);
                        }

                        if ($item->change_type === 'break1_end_at') {
                            $break1->break_end_at = $this->combineDateAndTime($targetDate, $item->after_value);
                        }
                        break;

                    case 'break2_start_at':
                    case 'break2_end_at':
                        if (! $break2) {
                            $break2 = new BreakTime();
                            $break2->attendance_id = $attendance->id;
                        }

                        if ($item->change_type === 'break2_start_at') {
                            $break2->break_start_at = $this->combineDateAndTime($targetDate, $item->after_value);
                        }

                        if ($item->change_type === 'break2_end_at') {
                            $break2->break_end_at = $this->combineDateAndTime($targetDate, $item->after_value);
                        }
                        break;
                }
            }

            $attendance->status = $this->resolveStatus($attendance);
            $attendance->save();

            $this->saveOrDeleteBreak($break1);
            $this->saveOrDeleteBreak($break2);

            $correctionRequest->status = 1;
            $correctionRequest->approved_by = $admin->id;
            $correctionRequest->approved_at = now();
            $correctionRequest->save();
        });

        return redirect()
            ->route('admin.correction_request.show', ['id' => $correctionRequest->id])
            ->with('status', '申請を承認しました。');
    }

    private function combineDateAndTime(CarbonImmutable $date, ?string $time)
    {
        if (! $time) {
            return null;
        }

        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            $date->toDateString() . ' ' . $time
        );
    }

    private function saveOrDeleteBreak(?BreakTime $break): void
    {
        if (! $break) {
            return;
        }

        if (! $break->break_start_at && ! $break->break_end_at) {
            if ($break->exists) {
                $break->delete();
            }
            return;
        }

        $break->save();
    }

    private function resolveStatus(Attendance $attendance): int
    {
        if (! $attendance->clock_in_at) {
            return 0;
        }

        if ($attendance->clock_out_at) {
            return 3;
        }

        return 1;
    }
}
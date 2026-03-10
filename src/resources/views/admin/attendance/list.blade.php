@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/admin/attendance_list.css') }}">
@endsection

@section('content')
<div class="admin-attendance-list-page">
    <div class="admin-attendance-list-page__inner">
        <h1 class="admin-attendance-list-page__title">
            {{ $targetDate->format('Y年n月j日') }}の勤怠
        </h1>

        <div class="admin-attendance-list-page__date-nav">
            <a
                href="{{ route('admin.attendance.list', ['date' => $prevDate]) }}"
                class="admin-attendance-list-page__date-link"
            >
                ← 前日
            </a>

            <div class="admin-attendance-list-page__date-form">
                <button
                    type="button"
                    class="admin-attendance-list-page__date-current admin-attendance-list-page__date-picker-button"
                    onclick="openDatePicker()"
                >
                    📅 {{ $targetDate->format('Y/m/d') }}
                </button>

                <form
                    action="{{ route('admin.attendance.list') }}"
                    method="GET"
                    class="admin-attendance-list-page__date-hidden-form"
                >
                    <input
                        type="date"
                        id="target_date"
                        name="date"
                        value="{{ $targetDate->toDateString() }}"
                        class="admin-attendance-list-page__date-input"
                        onchange="this.form.submit()"
                    >
                </form>
            </div>

            <a
                href="{{ route('admin.attendance.list', ['date' => $nextDate]) }}"
                class="admin-attendance-list-page__date-link"
            >
                翌日 →
            </a>
        </div>

        <script>
            function openDatePicker() {
                const input = document.getElementById('target_date');

                if (input.showPicker) {
                    input.showPicker();
                } else {
                    input.focus();
                    input.click();
                }
            }
        </script>

        <div class="admin-attendance-list-page__table-wrap">
            <table class="admin-attendance-list-table">
                <thead>
                    <tr>
                        <th>名前</th>
                        <th>出勤</th>
                        <th>退勤</th>
                        <th>休憩</th>
                        <th>合計</th>
                        <th>詳細</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        @php
                            $attendance = $user->attendances->first();

                            $clockIn = $attendance?->clock_in_at ? \Carbon\Carbon::parse($attendance->clock_in_at) : null;
                            $clockOut = $attendance?->clock_out_at ? \Carbon\Carbon::parse($attendance->clock_out_at) : null;

                            $breakSeconds = 0;

                            if ($attendance) {
                                foreach ($attendance->breaks as $break) {
                                    if ($break->break_start_at && $break->break_end_at) {
                                        $breakSeconds += \Carbon\Carbon::parse($break->break_start_at)
                                            ->diffInSeconds(\Carbon\Carbon::parse($break->break_end_at));
                                    }
                                }
                            }

                            $breakMinutes = floor($breakSeconds / 60);
                            $breakHours = floor($breakMinutes / 60);
                            $breakRemainMinutes = $breakMinutes % 60;

                            $workMinutes = 0;

                            if ($clockIn && $clockOut) {
                                $workMinutes = floor(($clockIn->diffInSeconds($clockOut) - $breakSeconds) / 60);
                            }

                            $workHours = floor($workMinutes / 60);
                            $workRemainMinutes = $workMinutes % 60;
                        @endphp

                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $clockIn ? $clockIn->format('H:i') : '' }}</td>
                            <td>{{ $clockOut ? $clockOut->format('H:i') : '' }}</td>
                            <td>
                                {{ $breakSeconds > 0 ? sprintf('%02d:%02d', $breakHours, $breakRemainMinutes) : '' }}
                            </td>
                            <td>
                                {{ ($clockIn && $clockOut) ? sprintf('%02d:%02d', $workHours, $workRemainMinutes) : '' }}
                            </td>
                            <td>
                                @if ($attendance)
                                    <a href="{{ route('admin.attendance.show', ['date' => $targetDate->toDateString(), 'user_id' => $user->id]) }}">
                                        詳細
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
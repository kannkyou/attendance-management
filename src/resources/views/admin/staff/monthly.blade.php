@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/admin/staff_monthly.css') }}">
@endsection

@section('content')
<div class="attendance-list">
    <div class="attendance-list__container">
        <div class="attendance-list__header">
            <h2 class="attendance-list__title">
                <span class="attendance-list__title-mark"></span>
                {{ $staff->name }}さんの勤怠
            </h2>

            <div class="attendance-list__monthbar">
                <a class="attendance-list__monthbtn" href="{{ route('admin.attendance.staff', ['id' => $staff->id, 'month' => $prevMonth->format('Y-m')]) }}">
                    ← 前月
                </a>

                <div class="attendance-list__monthcenter">
                    <span class="attendance-list__calendar-icon" aria-hidden="true">📅</span>
                    <label class="attendance-list__monthlabel" for="js-month-picker">
                        {{ $month->format('Y/m') }}
                    </label>
                    <input id="js-month-picker" class="attendance-list__monthpicker" type="month" value="{{ $month->format('Y-m') }}">
                </div>

                <a class="attendance-list__monthbtn" href="{{ route('admin.attendance.staff', ['id' => $staff->id, 'month' => $nextMonth->format('Y-m')]) }}">
                    翌月 →
                </a>
            </div>
        </div>

        <div class="attendance-list__table-wrap">
            <table class="attendance-list__table">
                <thead>
                    <tr>
                        <th class="col-date">日付</th>
                        <th class="col-time">出勤</th>
                        <th class="col-time">退勤</th>
                        <th class="col-time">休憩</th>
                        <th class="col-time">合計</th>
                        <th class="col-action">詳細</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="{{ $row['has_record'] ? '' : 'is-empty' }}">
                            <td class="col-date">{{ $row['date_label'] }}</td>
                            <td class="col-time">{{ $row['clock_in'] }}</td>
                            <td class="col-time">{{ $row['clock_out'] }}</td>
                            <td class="col-time">{{ $row['break'] }}</td>
                            <td class="col-time col-total">{{ $row['total'] }}</td>
                            <td class="col-action">
                                <a
                                    class="attendance-list__detail-link"
                                    href="{{ route('admin.attendance.show', ['date' => $row['date_key'], 'user_id' => $staff->id]) }}"
                                >
                                    詳細
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="attendance-list__actions">
            <a
                class="attendance-list__csv-button"
                href="{{ route('admin.attendance.staff.csv', ['id' => $staff->id, 'month' => $month->format('Y-m')]) }}"
            >
                CSV出力
            </a>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
(function () {
    const picker = document.getElementById('js-month-picker');
    const label = document.querySelector('label[for="js-month-picker"]');
    if (!picker || !label) return;

    label.addEventListener('click', function (e) {
        if (typeof picker.showPicker === 'function') {
            e.preventDefault();
            picker.showPicker();
            return;
        }

        picker.focus();
        picker.click();
    });

    picker.addEventListener('change', function () {
        const v = picker.value;
        if (!v) return;
        const url = new URL(window.location.href);
        url.searchParams.set('month', v);
        window.location.href = url.toString();
    });
})();
</script>
@endsection
@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/staff/monthly.css') }}">
@endsection

@section('content')
<div class="attendance-list">
	<div class="attendance-list__container">

		<div class="attendance-list__header">
			<h2 class="attendance-list__title">
				<span class="attendance-list__title-mark"></span>
				勤怠一覧
			</h2>

			<div class="attendance-list__monthbar">
				<a class="attendance-list__monthbtn" href="{{ route('attendance.list', ['month' => $prevMonth->format('Y-m')]) }}">
					← 前月
				</a>

				<div class="attendance-list__monthcenter">
					<span class="attendance-list__calendar-icon" aria-hidden="true">📅</span>
					<label class="attendance-list__monthlabel" for="js-month-picker">
						{{ $month->format('Y/m') }}
					</label>
					<input id="js-month-picker" class="attendance-list__monthpicker" type="month" value="{{ $month->format('Y-m') }}">
				</div>

				<a class="attendance-list__monthbtn" href="{{ route('attendance.list', ['month' => $nextMonth->format('Y-m')]) }}">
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
								<a class="attendance-list__detail-link"
									href="{{ route('attendance.show', ['date' => $row['date_key']]) }}">
									詳細
								</a>
							</td>
						</tr>
					@endforeach
				</tbody>
			</table>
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

    // クリックで月ピッカー
    label.addEventListener('click', function (e) {
        // Chrome系は showPicker が使える
        if (typeof picker.showPicker === 'function') {
            e.preventDefault();
            picker.showPicker();
            return;
        }

        picker.focus();
        picker.click();
    });

    picker.addEventListener('change', function () {
        const v = picker.value; // "YYYY-MM"
        if (!v) return;
        const url = new URL(window.location.href);
        url.searchParams.set('month', v);
        window.location.href = url.toString();
    });
})();
</script>
@endsection
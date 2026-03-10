@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/staff/attendance.css') }}">
@endsection

@section('content')
<div class="attendance">
    <div class="attendance__container">
        <div class="attendance__status">{{ $statusLabel }}</div>

        <div class="attendance__date" id="js-date">----</div>
        <div class="attendance__time" id="js-time">--:--</div>

        {{-- ボタン出し分け --}}
        @php
            $status = (int)($attendance->status ?? 0);
        @endphp

        @if ($status === 0) {{-- 勤務外 --}}
            <form method="POST" action="{{ route('attendance.clock_in') }}">
                @csrf
                <button class="attendance__button" type="submit">出勤</button>
            </form>
        @elseif ($status === 1) {{-- 出勤中 --}}
            <div class="attendance__button-row">
				<form method="POST" action="{{ route('attendance.clock_out') }}">
					@csrf
					<button class="attendance__button" type="submit">退勤</button>
				</form>

                <form method="POST" action="{{ route('attendance.break_start') }}">
        			@csrf
        			 <button class="attendance__button attendance__button--ghost" type="submit">
						休憩入
					</button>
				</form>
            </div>
		@elseif ($status === 2) {{-- 休憩中 --}}
		<div class="attendance__button-row">
			<form method="POST" action="{{ route('attendance.break_end') }}">
				@csrf
				 <button class="attendance__button attendance__button--ghost" type="submit">
					休憩戻
				</button>
			</form>
		</div>
        @else {{-- 退勤済 --}}
            <div class="attendance__done">お疲れ様でした。</div>
        @endif
    </div>
</div>
@endsection

@section('js')
<script>
(function () {
	const dateEl = document.getElementById('js-date');
	const timeEl = document.getElementById('js-time');

	function pad(n) { return String(n).padStart(2, '0'); }
	function formatDateJP(d) {
		const y = d.getFullYear();
		const m = d.getMonth() + 1;
		const day = d.getDate();
		const w = ['日','月','火','水','木','金','土'][d.getDay()];
		return `${y}年${m}月${day}日(${w})`;
	}

	function render() {
		const now = new Date();
		dateEl.textContent = formatDateJP(now);
		timeEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}`;
	}

	render();
	setInterval(render, 1000);
})();
</script>
@endsection
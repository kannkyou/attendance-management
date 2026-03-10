@extends('layouts.app')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/staff/detail.css') }}">
@endsection

@section('content')
    <div class="attendance-detail">
        <div class="attendance-detail__container">
            <h2 class="attendance-detail__title">
                <span class="attendance-detail__title-mark"></span>
                勤怠詳細
            </h2>

            @if (session('status'))
                <p class="attendance-detail__status">{{ session('status') }}</p>
            @endif

            @error('pending')
                <p class="attendance-detail__error">{{ $message }}</p>
            @enderror

            @error('no_change')
                <p class="attendance-detail__error">{{ $message }}</p>
            @enderror

            <form method="POST" action="{{ route('attendance.correction.store', ['date' => $targetDate->toDateString()]) }}">
                @csrf

                <div class="attendance-detail__card">
                    <div class="attendance-detail__row">
                        <div class="attendance-detail__label">名前</div>
                        <div class="attendance-detail__value">
                            <div class="attendance-detail__content-grid">
                                <div class="attendance-detail__name">{{ $user->name }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="attendance-detail__row">
                        <div class="attendance-detail__label">日付</div>
                        <div class="attendance-detail__value">
                            <div class="attendance-detail__content-grid">
                                <div class="attendance-detail__date-year">{{ $targetDate->format('Y年') }}</div>
                                <div class="attendance-detail__date-day">{{ $targetDate->format('n月j日') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="attendance-detail__row">
                        <div class="attendance-detail__label">出勤・退勤</div>
                        <div class="attendance-detail__value">
                            <div class="attendance-detail__content-grid">
                                @if ($isPending)
                                    <div class="attendance-detail__fixed-time attendance-detail__input--left">
                                        {{ $displayValues['clock_in_at'] ?: '--:--' }}
                                    </div>
                                    <span class="attendance-detail__separator">～</span>
                                    <div class="attendance-detail__fixed-time attendance-detail__input--right">
                                        {{ $displayValues['clock_out_at'] ?: '--:--' }}
                                    </div>
                                @else
                                    <input
                                        class="attendance-detail__input attendance-detail__input--time attendance-detail__input--left"
                                        type="time"
                                        name="clock_in_at"
                                        value="{{ old('clock_in_at', $displayValues['clock_in_at']) }}"
                                    >
                                    <span class="attendance-detail__separator">～</span>
                                    <input
                                        class="attendance-detail__input attendance-detail__input--time attendance-detail__input--right"
                                        type="time"
                                        name="clock_out_at"
                                        value="{{ old('clock_out_at', $displayValues['clock_out_at']) }}"
                                    >
                                @endif
                            </div>

                            @error('clock_in_at')
                                <p class="attendance-detail__error">{{ $message }}</p>
                            @enderror

                            @error('clock_out_at')
                                <p class="attendance-detail__error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="attendance-detail__row">
                        <div class="attendance-detail__label">休憩</div>
                            <div class="attendance-detail__value">
                                <div class="attendance-detail__content-grid">
                                    @if ($isPending)
                                        <div class="attendance-detail__fixed-time attendance-detail__input--left">
                                            {{ $displayValues['break1_start_at'] ?: '--:--' }}
                                        </div>
                                        <span class="attendance-detail__separator">～</span>
                                        <div class="attendance-detail__fixed-time attendance-detail__input--right">
                                            {{ $displayValues['break1_end_at'] ?: '--:--' }}
                                        </div>
                                    @else
                                        <input
                                            class="attendance-detail__input attendance-detail__input--time attendance-detail__input--left"
                                            type="time"
                                            name="break1_start_at"
                                            value="{{ old('break1_start_at', $displayValues['break1_start_at']) }}"
                                        >
                                        <span class="attendance-detail__separator">～</span>
                                        <input
                                            class="attendance-detail__input attendance-detail__input--time attendance-detail__input--right"
                                            type="time"
                                            name="break1_end_at"
                                            value="{{ old('break1_end_at', $displayValues['break1_end_at']) }}"
                                        >
                                    @endif
                                </div>

                                @error('break1_start_at')
                                    <p class="attendance-detail__error">{{ $message }}</p>
                                @enderror

                                @error('break1_end_at')
                                    <p class="attendance-detail__error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                    <div class="attendance-detail__row">
                        <div class="attendance-detail__label">休憩2</div>
                        <div class="attendance-detail__value">
                            <div class="attendance-detail__content-grid">
                                @if ($isPending)
                                    <div class="attendance-detail__fixed-time attendance-detail__input--left">
                                        {{ $displayValues['break2_start_at'] ?: '--:--' }}
                                    </div>
                                    <span class="attendance-detail__separator">～</span>
                                    <div class="attendance-detail__fixed-time attendance-detail__input--right">
                                        {{ $displayValues['break2_end_at'] ?: '--:--' }}
                                    </div>
                                @else
                                    <input
                                        class="attendance-detail__input attendance-detail__input--time attendance-detail__input--left"
                                        type="time"
                                        name="break2_start_at"
                                        value="{{ old('break2_start_at', $displayValues['break2_start_at']) }}"
                                    >
                                    <span class="attendance-detail__separator">～</span>
                                    <input
                                        class="attendance-detail__input attendance-detail__input--time attendance-detail__input--right"
                                        type="time"
                                        name="break2_end_at"
                                        value="{{ old('break2_end_at', $displayValues['break2_end_at']) }}"
                                    >
                                @endif
                            </div>

                            @error('break2_start_at')
                                <p class="attendance-detail__error">{{ $message }}</p>
                            @enderror

                            @error('break2_end_at')
                                <p class="attendance-detail__error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="attendance-detail__row attendance-detail__row--textarea">
                        <div class="attendance-detail__label">備考</div>
                        <div class="attendance-detail__value">
                            <div class="attendance-detail__content-grid">
                                @if ($isPending)
                                    <div class="attendance-detail__fixed-note">
                                        {!! nl2br(e($displayValues['note'] ?: '')) !!}
                                    </div>
                                @else
                                    <textarea
                                        class="attendance-detail__textarea"
                                        name="note"
                                        rows="4"
                                    >{{ old('note', $displayValues['note']) }}</textarea>
                                @endif
                            </div>

                            @error('note')
                                <p class="attendance-detail__error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="attendance-detail__actions">
                    @if ($isPending)
                        <p class="attendance-detail__locked-message">※承認待ちのため修正はできません。</p>
                    @else
                        <button class="attendance-detail__button" type="submit">修正</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
@endsection
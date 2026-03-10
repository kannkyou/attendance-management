@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/admin/detail.css') }}">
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
                        <div class="attendance-detail__fixed-time attendance-detail__input--left">
                            {{ $displayValues['clock_in_at'] ?: '--:--' }}
                        </div>
                        <span class="attendance-detail__separator">～</span>
                        <div class="attendance-detail__fixed-time attendance-detail__input--right">
                            {{ $displayValues['clock_out_at'] ?: '--:--' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="attendance-detail__row">
                <div class="attendance-detail__label">休憩</div>
                <div class="attendance-detail__value">
                    <div class="attendance-detail__content-grid">
                        <div class="attendance-detail__fixed-time attendance-detail__input--left">
                            {{ $displayValues['break1_start_at'] ?: '--:--' }}
                        </div>
                        <span class="attendance-detail__separator">～</span>
                        <div class="attendance-detail__fixed-time attendance-detail__input--right">
                            {{ $displayValues['break1_end_at'] ?: '--:--' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="attendance-detail__row">
                <div class="attendance-detail__label">休憩2</div>
                <div class="attendance-detail__value">
                    <div class="attendance-detail__content-grid">
                        <div class="attendance-detail__fixed-time attendance-detail__input--left">
                            {{ $displayValues['break2_start_at'] ?: '--:--' }}
                        </div>
                        <span class="attendance-detail__separator">～</span>
                        <div class="attendance-detail__fixed-time attendance-detail__input--right">
                            {{ $displayValues['break2_end_at'] ?: '--:--' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="attendance-detail__row attendance-detail__row--textarea">
                <div class="attendance-detail__label">備考</div>
                <div class="attendance-detail__value">
                    <div class="attendance-detail__content-grid">
                        <div class="attendance-detail__fixed-note">
                            {!! nl2br(e($displayValues['note'] ?: '')) !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="attendance-detail__actions">
            @if ($isApproved)
                <button class="attendance-detail__button attendance-detail__button--approved" type="button" disabled>
                    承認済み
                </button>
            @else
                <form method="POST" action="{{ route('admin.correction_request.approve', ['id' => $correctionRequest->id]) }}">
                    @csrf
                    <button class="attendance-detail__button" type="submit">
                        承認
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
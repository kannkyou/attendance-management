@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/auth/verify-email.css') }}">
@endsection

@section('content')
<div class="verify-email-page">
    <div class="verify-email-page__inner">

        <p class="verify-email-page__message">
            登録していただいたメールアドレスに認証メールを送付しました。<br>
            メール認証を完了してください。
        </p>

        @if (session('status') === 'verification-link-sent')
            <p class="verify-email-page__status">
                認証メールを再送しました。
            </p>
        @endif

        <div class="verify-email-page__button-area">
            <a
                href="http://localhost:8025/#"
                target="_blank"
                rel="noopener noreferrer"
                class="verify-email-page__verify-button"
            >
                認証はこちらから
            </a>
        </div>

        <div class="verify-email-page__resend-area">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button
                    type="submit"
                    class="verify-email-page__resend-button"
                >
                    認証メールを再送する
                </button>
            </form>
        </div>

    </div>
</div>
@endsection
@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/auth/login.css') }}">
@endsection

@section('content')
<div class="login-form__content">
  <div class="login-form__heading">
    <h1>ログイン</h1>
  </div>

  <form class="form" action="{{ route('login') }}" method="POST" novalidate>
    @csrf

    <div class="form__group">
      <div class="form__group-title">
        <span class="form__label--item">メールアドレス</span>
      </div>

      <div class="form__group-content">
        <div class="form__input--text">
          <input
            type="email"
            name="email"
            value="{{ old('email') }}"
          >
        </div>

        <p class="form__error">
          @error('email')
            {{ $message }}
          @enderror
        </p>
      </div>
    </div>

    <div class="form__group">
      <div class="form__group-title">
        <span class="form__label--item">パスワード</span>
      </div>

      <div class="form__group-content">
        <div class="form__input--text">
          <input
            type="password"
            name="password"
          >
        </div>

        <p class="form__error">
          @error('password')
            {{ $message }}
          @enderror
        </p>
      </div>
    </div>

    <div class="form__button">
      <button class="form__button-submit" type="submit">ログインする</button>
    </div>
  </form>

  <div class="login__link">
    <a class="login__button-submit" href="{{ route('register') }}">会員登録はこちら</a>
  </div>
</div>
@endsection

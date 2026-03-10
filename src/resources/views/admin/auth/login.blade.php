@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/admin/login.css') }}">
@endsection

@section('content')
<div class="login-form__content">
	<div class="login-form__heading">
		<h1>管理者ログイン</h1>
	</div>

 	 <form class="form" action="{{ route('login') }}" method="POST" novalidate>
    	@csrf

		<input type="hidden" name="login_type" value="admin">

		<div class="form__group">
			<div class="form__group-title">
				<span class="form__label--item">メールアドレス</span>
			</div>

			<div class="form__group-content">
				<div class="form__input--text">
					<input type="email" name="email" value="{{ old('email') }}">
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
					<input type="password" name="password">
				</div>

				<p class="form__error">
				@error('password')
					{{ $message }}
				@enderror
				</p>
			</div>
		</div>

		<div class="form__button">
			<button class="form__button-submit" type="submit">管理者ログインする</button>
		</div>
  	</form>
</div>
@endsection

<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>勤怠管理アプリ</title>
    <link rel="stylesheet" href="{{ asset('css/common.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/sanitize.css') }}" />
    @yield('css')
</head>

<body>

    @php
        // login / register ページの判定
        $isAuthPage = request()->routeIs('login', 'register');
    @endphp

    <header class="header">
        <div class="header__inner">
            <a class="header__logo" href="{{ url('/attendance') }}">
                <img src="{{ asset('images/COACHTECH.png') }}" alt="勤怠管理アプリ">
            </a>

        {{-- ヘッダー（ログイン/会員登録では非表示） --}}
            @if (!$isAuthPage && auth()->check())
                <nav class="header-nav">
                    <ul class="header-nav__list">

                        {{-- 一般ユーザー --}}
                        @if (auth()->user()->role === 'member')
                            <li class="header-nav__item">
                                <a class="header-nav__link" href="/attendance">勤怠</a>
                            </li>
                            <li class="header-nav__item">
                                <a class="header-nav__link" href="/attendance/list">勤怠一覧</a>
                            </li>
                            <li class="header-nav__item">
                                <a class="header-nav__link" href="/correction_request/list">申請</a>
                            </li>
                        @endif

                        {{-- 管理者 --}}
                        @if (auth()->user()->role === 'admin')
                            <li class="header-nav__item">
                                <a class="header-nav__link" href="/admin/attendance/list">勤怠一覧</a>
                            </li>
                            <li class="header-nav__item">
                                <a class="header-nav__link" href="/admin/staff/list">スタッフ一覧</a>
                            </li>
                            <li class="header-nav__item">
                                <a class="header-nav__link" href="/admin/correction_request/list">申請一覧</a>
                            </li>
                        @endif

                        {{-- 共通：ログアウト --}}
                        <li class="header-nav__item">
                            <form method="POST" action="{{ route('logout') }}" class="header-nav__form">
                                @csrf
                                <button type="submit" class="header-nav__link header-nav__button">
                                    ログアウト
                                </button>
                            </form>
                        </li>

                    </ul>
                </nav>
            @endif
        </div>
    </header>

    <main class="main">
        @yield('content')
    </main>

    @yield('js')
</body>
</html>
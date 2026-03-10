<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Fortify;
use App\Http\Responses\LogoutResponse;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CreatesNewUsers::class, CreateNewUser::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::registerView(fn () => view('auth.register'));

        Fortify::loginView(function () {
            if (Auth::check()) {
                if (Auth::user()->role === 'admin') {
                    return redirect()->route('admin.attendance.list');
                }

                return redirect()->route('attendance.index');
            }

            return view('auth.login');
        });

        Fortify::verifyEmailView(fn () => view('auth.verify-email'));

        Fortify::authenticateUsing(function (Request $request) {
            Validator::make(
                $request->all(),
                [
                    'email' => ['required'],
                    'password' => ['required'],
                ],
                [
                    'email.required' => 'メールアドレスを入力してください',
                    'password.required' => 'パスワードを入力してください',
                ]
            )->validate();

            $credentials = $request->only('email', 'password');

            if (! Auth::attempt($credentials)) {
                throw ValidationException::withMessages([
                    'email' => ['ログイン情報が登録されていません'],
                ]);
            }

            $user = Auth::user();

            if ($request->login_type === 'admin') {
                if ($user->role !== 'admin') {
                    Auth::logout();

                    throw ValidationException::withMessages([
                        'email' => ['管理者アカウントではありません'],
                    ]);
                }
            } else {
                if ($user->role === 'admin') {
                    Auth::logout();

                    throw ValidationException::withMessages([
                        'email' => ['管理者は管理者ログイン画面からログインしてください'],
                    ]);
                }
            }

            return $user;
        });

        $this->app->instance(LoginResponse::class, new class implements LoginResponse {
            public function toResponse($request)
            {
                if (auth()->user()->role === 'admin') {
                    return redirect('/admin/attendance/list');
                }

                return redirect('/attendance');
            }
        });
    }
}
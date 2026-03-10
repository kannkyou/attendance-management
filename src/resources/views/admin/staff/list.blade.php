@extends('layouts.app')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/admin/staff_list.css') }}">
@endsection

@section('content')
    <div class="admin-staff-list-page">
        <div class="admin-staff-list-page__container">
            <h1 class="admin-staff-list-page__title">
                <span class="admin-staff-list-page__title-mark"></span>
                スタッフ一覧
            </h1>

            <div class="admin-staff-list-page__table-wrap">
                <table class="admin-staff-list-table">
                    <thead>
                        <tr>
                            <th>名前</th>
                            <th>メールアドレス</th>
                            <th>月次勤怠</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staffs as $staff)
                            <tr>
                                <td>{{ $staff->name }}</td>
                                <td>{{ $staff->email }}</td>
                                <td>
                                    <a href="{{ route('admin.attendance.staff', ['id' => $staff->id]) }}">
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
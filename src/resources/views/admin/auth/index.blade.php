@extends('layouts.app')

@section('content')
<div style="padding: 40px;">
    <h1>管理者画面</h1>

    <form action="{{ route('admin.logout') }}" method="post">
        @csrf
        <button type="submit">ログアウト</button>
    </form>
</div>
@endsection
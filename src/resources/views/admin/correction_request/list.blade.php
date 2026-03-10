@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/admin/requests.css') }}">
@endsection

@section('content')
<div class="request-list-page">
    <div class="request-list-page__inner">
        <h1 class="request-list-page__title">申請一覧</h1>

        <div class="request-list-page__tabs">
            <a
                href="{{ route('admin.correction_request.list', ['tab' => 'waiting']) }}"
                class="request-list-page__tab {{ $tab === 'waiting' ? 'is-active' : '' }}"
            >
                承認待ち
            </a>

            <a
                href="{{ route('admin.correction_request.list', ['tab' => 'approved']) }}"
                class="request-list-page__tab {{ $tab === 'approved' ? 'is-active' : '' }}"
            >
                承認済み
            </a>
        </div>

        <div class="request-list-table-wrap">
            <table class="request-list-table">
                <thead>
                    <tr>
                        <th>状態</th>
                        <th>名前</th>
                        <th>対象日時</th>
                        <th>申請理由</th>
                        <th>申請日時</th>
                        <th>詳細</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($requests as $requestItem)
                        <tr>
                            <td>
                                {{ $requestItem->status === 0 ? '承認待ち' : '承認済み' }}
                            </td>

                            <td>
                                {{ $requestItem->attendance->user->name }}
                            </td>

                            <td>
                                {{ \Carbon\Carbon::parse($requestItem->attendance->work_date)->format('Y/m/d') }}
                            </td>

                            <td>
                                {{ $requestItem->reason }}
                            </td>

                            <td>
                                {{ $requestItem->created_at->format('Y/m/d') }}
                            </td>

                            <td>
                                <a href="{{ route('admin.correction_request.show', ['id' => $requestItem->id]) }}">
                                    詳細
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">申請はありません</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="request-list-page__pagination">
            {{ $requests->links() }}
        </div>

    </div>
</div>
@endsection
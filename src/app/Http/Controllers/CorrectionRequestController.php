<?php

namespace App\Http\Controllers;

use App\Models\CorrectionRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CorrectionRequestController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'waiting');

        $query = CorrectionRequest::query()
            ->with(['attendance.user'])
            ->where('request_user', Auth::id());

        if ($tab === 'approved') {
            $query->where('status', 1);
        } else {
            $tab = 'waiting';
            $query->where('status', 0);
        }

        $requests = $query
            ->orderByDesc('created_at')
            ->paginate(10)
            ->appends(['tab' => $tab]);

        return view('correction_request.list', compact('requests', 'tab'));
    }
}

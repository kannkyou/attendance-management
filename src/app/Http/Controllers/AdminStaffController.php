<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class AdminStaffController extends Controller
{
   public function index()
    {
        $staffs = User::query()
            ->where('role', 'member')
            ->orderBy('id')
            ->get(['id', 'name', 'email']);

        return view('admin.staff.list', [
            'staffs' => $staffs,
        ]);
    }
}

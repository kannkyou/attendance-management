<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CorrectionRequestController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\AdminCorrectionRequestController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/attendance', [AttendanceController::class, 'index'])
        ->name('attendance.index');

    Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn'])
        ->name('attendance.clock_in');

    Route::post('/attendance/break-start', [AttendanceController::class, 'breakStart'])
        ->name('attendance.break_start');

    Route::post('/attendance/break-end', [AttendanceController::class, 'breakEnd'])
        ->name('attendance.break_end');

    Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])
        ->name('attendance.clock_out');

    Route::get('/attendance/list', [AttendanceController::class, 'list'])
        ->name('attendance.list');

    Route::get('/attendance/detail/{date}', [AttendanceController::class, 'show'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('attendance.show');

    Route::post('/attendance/detail/{date}', [AttendanceController::class, 'storeCorrectionRequest'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('attendance.correction.store');

    Route::get('/correction_request/list', [CorrectionRequestController::class, 'index'])
        ->name('correction_request.list');

    Route::get('/admin/attendance/list', [AdminAttendanceController::class, 'index'])
        ->name('admin.attendance.list');

    Route::get('/admin/attendance/{date}', [AdminAttendanceController::class, 'show'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('admin.attendance.show');
    
    Route::post('/admin/attendance/{date}', [AdminAttendanceController::class, 'update'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('admin.attendance.update');
    
    Route::get('/admin/staff/list', [AdminStaffController::class, 'index'])
        ->name('admin.staff.list');
    
    Route::get('/admin/attendance/staff/{id}', [AdminAttendanceController::class, 'staffMonthly'])
        ->whereNumber('id')
        ->name('admin.attendance.staff');
    
    Route::get('/admin/attendance/staff/{id}/csv', [AdminAttendanceController::class, 'exportStaffMonthlyCsv'])
        ->whereNumber('id')
        ->name('admin.attendance.staff.csv');

    Route::get('/admin/correction_request/list', [AdminCorrectionRequestController::class, 'index'])
        ->name('admin.correction_request.list');

    Route::get('/admin/correction_request/{id}', [AdminCorrectionRequestController::class, 'show'])
        ->whereNumber('id')
        ->name('admin.correction_request.show');

    Route::post('/admin/correction_request/{id}/approve', [AdminCorrectionRequestController::class, 'approve'])
        ->whereNumber('id')
        ->name('admin.correction_request.approve');

});

Route::get('/admin/login', function () {
    return view('admin.auth.login');
})->middleware('guest')->name('admin.login');
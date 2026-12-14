<?php

use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\AttendanceApplicationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceDetailController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::get('/', function () {
    return view('welcome');
});

// 会員登録・一般ログイン
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('guest:web')
    ->name('register.store');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware(['guest:web', 'throttle:login'])
    ->name('login.store');

// 一般ユーザー用ルート
Route::middleware(['auth', 'user', 'verified'])->group(function () {

    Route::get('/attendance', [AttendanceController::class, 'index'])
        ->name('attendance.index');

    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->name('attendance.store');

    Route::get('/attendance/list', [AttendanceController::class, 'list'])
        ->name('attendance.list');

    Route::get('/attendance/report', [AttendanceReportController::class, 'index'])
        ->name('attendance.report');

    Route::get('/attendance/detail/{id}', [AttendanceDetailController::class, 'show'])
        ->whereNumber('id')
        ->name('attendance.show');

    Route::post('/attendance/detail/{id}', [AttendanceDetailController::class, 'apply'])
        ->whereNumber('id')
        ->name('attendance.apply');

    Route::get('/application/{id}', [
        AttendanceApplicationController::class, 'show',
    ])
        ->whereNumber('id')
        ->name('application.show');
});

// 修正申請一覧（一般ユーザー・管理者共通）
Route::get('/stamp_correction_request/list', [
    AttendanceApplicationController::class, 'index',
])
    ->middleware(['auth', 'verified'])
    ->name('application.index');

// 管理者ログイン
Route::get('/admin/login', function () {
    return view('admin.admin-login');
})
    ->middleware('guest')
    ->name('admin.login');

Route::post('/admin/login', [
    AuthController::class, 'adminLogin',
])
    ->middleware(['guest', 'throttle:login'])
    ->name('admin.login.store');

// 管理者用ルート
Route::middleware(['auth', 'admin', 'verified'])->group(function () {

    Route::get('/admin/attendance/list', [
        AdminAttendanceController::class, 'index',
    ])
        ->name('admin.attendance.list');
    Route::get('/admin/attendance/{id}', [
        AdminAttendanceController::class, 'show',
    ])
        ->whereNumber('id')
        ->name('admin.attendance.show');

    Route::post('/admin/attendance/{id}', [
        AdminAttendanceController::class, 'update',
    ])
        ->whereNumber('id')
        ->name('admin.attendance.update');

    Route::get('/admin/staff/list', [
        AdminStaffController::class, 'index',
    ])
        ->name('admin.staff.list');

    Route::get('/admin/attendance/staff/{id}', [
        AdminStaffController::class, 'attendanceList',
    ])
        ->whereNumber('id')
        ->name('admin.staff.attendance.list');

    Route::post('/export', [
        AdminStaffController::class, 'export',
    ])
        ->name('admin.attendance.export');

    Route::get('/stamp_correction_request/approve/{id}', [
        AdminApplicationController::class, 'show',
    ])
        ->whereNumber('id')
        ->name('admin.application.show');

    Route::post('/stamp_correction_request/approve/{id}', [
        AdminApplicationController::class, 'approve',
    ])
        ->whereNumber('id')
        ->name('admin.application.approve');

    Route::post('/admin/logout', [
        AuthenticatedSessionController::class, 'destroy',
    ])
        ->withoutMiddleware('verified')
        ->name('admin.logout');
});

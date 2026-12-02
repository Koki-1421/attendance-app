<?php

use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceApplicationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/attendance', [AttendanceController::class, 'index'])
    ->middleware('auth')
    ->name('attendance.index');

Route::post('/attendance', [AttendanceController::class, 'store'])
    ->middleware('auth')
    ->name('attendance.store');

Route::get('/attendance/list', [AttendanceController::class, 'list'])
    ->middleware('auth')
    ->name('attendance.list');

Route::get('/attendance/{id}', [AttendanceController::class, 'show'])
->middleware('auth')
->whereNumber('id')
->name('attendance.show');

Route::post('/attendance/{id}', [AttendanceController::class, 'apply'])
    ->middleware('auth')
    ->whereNumber('id')
    ->name('attendance.apply');

Route::get('/stamp_correction_request/list', [
AttendanceApplicationController::class, 'index'
])
    ->middleware('auth')
    ->name('application.index');

Route::get('/application/{id}', [
AttendanceApplicationController::class, 'show'
])
    ->middleware('auth')
    ->whereNumber('id')
    ->name('application.show');
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;

Route::get('/', [AttendanceController::class, 'index'])->name('attendance.index');
Route::post('/attendance/recognize', [AttendanceController::class, 'processRecognition'])->name('attendance.recognize');
Route::get('/attendance/history/{nim}', [AttendanceController::class, 'history'])->name('attendance.history');

Route::get('/register-face', [AttendanceController::class, 'showRegister'])->name('attendance.register');
Route::post('/register-face', [AttendanceController::class, 'storeRegister'])->name('attendance.register.store');
Route::post('/register-face/verify-pose', [AttendanceController::class, 'verifyPose'])->name('attendance.verify.pose');
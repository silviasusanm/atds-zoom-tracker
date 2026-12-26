<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;

Route::get('/', fn() => redirect()->route('login'));

// Autentikasi NIM / NIDN
Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'authenticate'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Area Terautentikasi
Route::middleware('auth')->group(function () {
    // Dashboard Mahasiswa
    Route::get('/mahasiswa/dashboard', [DashboardController::class, 'mahasiswaIndex'])
        ->name('mahasiswa.dashboard');
    Route::post('/mahasiswa/join/{session}', [DashboardController::class, 'recordJoin'])
        ->name('mahasiswa.join');
    Route::post('/mahasiswa/leave/{attendance}', [DashboardController::class, 'recordLeave'])
        ->name('mahasiswa.leave');

    // Dashboard Dosen
    Route::get('/dosen/dashboard', [DashboardController::class, 'dosenIndex'])
        ->name('dosen.dashboard');
    Route::patch('/dosen/attendance/{attendance}/validate', [DashboardController::class, 'validateAttendance'])
        ->name('dosen.validate');
});

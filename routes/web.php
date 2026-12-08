<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\SystemController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect(Auth::check() ? '/dashboard' : '/login'));

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::view('/register', 'auth.register');
    Route::post('/register', [AuthController::class, 'register']);
    // Live policy feedback on the register form (nothing is stored).
    Route::post('/register/validate', [CheckerController::class, 'validateLive'])->middleware('throttle:60,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/checker', [CheckerController::class, 'index']);
    Route::post('/checker/validate', [CheckerController::class, 'validateLive']);
    Route::post('/checker', [CheckerController::class, 'store']);

    Route::get('/systems', [SystemController::class, 'index']);
    Route::post('/systems', [SystemController::class, 'store']);
    Route::delete('/systems/{apiKey}', [SystemController::class, 'destroy']);

    Route::get('/my-policy', [PolicyController::class, 'edit']);
    Route::post('/my-policy', [PolicyController::class, 'update']);
    Route::delete('/my-policy', [PolicyController::class, 'destroy']);

    Route::prefix('admin')->middleware('admin')->group(function () {
        Route::redirect('/', '/dashboard');
        Route::get('/policy', [AdminController::class, 'policy']);
        Route::post('/policy', [AdminController::class, 'updatePolicy']);
        Route::get('/logs', [AdminController::class, 'logs']);
        Route::get('/reports', [AdminController::class, 'reports']);
        Route::get('/reports.csv', [AdminController::class, 'reportsCsv']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users/{user}/role', [AdminController::class, 'updateRole']);
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser']);
    });
});

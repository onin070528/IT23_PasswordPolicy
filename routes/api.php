<?php

use App\Http\Controllers\Api\PasswordApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['api.key', 'throttle:120,1'])->group(function () {
    Route::get('/policy', [PasswordApiController::class, 'policy']);
    Route::post('/password/check', [PasswordApiController::class, 'check']);
});

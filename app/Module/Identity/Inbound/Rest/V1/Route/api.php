<?php

declare(strict_types=1);

use App\Module\Identity\Inbound\Rest\V1\Controller\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('/v1')->name('identity.')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:5,1')
        ->name('auth.password.forgot');
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:10,1')
        ->name('auth.password.reset');
});

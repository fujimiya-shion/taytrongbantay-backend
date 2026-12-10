<?php

declare(strict_types=1);

use App\Module\Identity\Inbound\Rest\V1\Controller\AuthController;
use App\Module\Identity\Inbound\Rest\V1\Controller\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('/v1')->name('identity.')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');

    Route::middleware('auth')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'changePassword'])->name('profile.password');
    });
});

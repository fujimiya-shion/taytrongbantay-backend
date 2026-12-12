<?php

declare(strict_types=1);

use App\Module\Identity\Inbound\Rest\V1\Controller\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('/v1')->name('identity.')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('auth.logout');
});

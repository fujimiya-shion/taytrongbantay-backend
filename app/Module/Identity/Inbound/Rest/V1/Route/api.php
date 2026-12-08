<?php

declare(strict_types=1);

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Inbound\Rest\V1\Controller\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('/v1')->name('identity.')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::get('/auth/email/verify/{type}/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->whereIn('type', array_column(AccountType::cases(), 'value'))
        ->whereNumber('id')
        ->name('auth.email.verify');
    Route::post('/auth/email/resend', [AuthController::class, 'resendVerificationEmail'])->name('auth.email.resend');
});

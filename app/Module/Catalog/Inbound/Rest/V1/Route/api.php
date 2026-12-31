<?php

declare(strict_types=1);

use App\Module\Catalog\Inbound\Rest\V1\Controller\ChurchController;
use App\Module\Catalog\Inbound\Rest\V1\Controller\ProvinceController;
use Illuminate\Support\Facades\Route;

// Công khai: form đăng ký cần chọn Hội thánh khi chưa có tài khoản.
Route::prefix('/v1')->name('catalog.')->group(function () {
    Route::get('/churches', [ChurchController::class, 'index'])->name('churches.index');
    Route::get('/churches/{id}', [ChurchController::class, 'show'])->whereNumber('id')->name('churches.show');
    Route::get('/provinces', [ProvinceController::class, 'index'])->name('provinces.index');
});

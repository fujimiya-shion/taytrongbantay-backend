<?php

declare(strict_types=1);

use App\Module\Game\Inbound\Rest\V1\Controller\GameController;
use Illuminate\Support\Facades\Route;

Route::prefix('/v1')->name('game.')->group(function () {
    Route::get('/games', [GameController::class, 'index'])->name('games.index');
});

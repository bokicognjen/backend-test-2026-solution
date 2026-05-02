<?php

use App\Http\Controllers\Api\GameController;
use Illuminate\Support\Facades\Route;

Route::post('/flip', [GameController::class, 'flip'])->name('api.flip');

<?php

use App\Http\Controllers\Api\FaycastStatsController;
use Illuminate\Support\Facades\Route;

Route::get('/stats', FaycastStatsController::class)
    ->name('stats');

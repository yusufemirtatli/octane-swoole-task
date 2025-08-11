<?php

use App\Http\Controllers\ServiceAController;
use App\Http\Controllers\ServiceBController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/produce', [ServiceAController::class, 'produce']);
Route::post('/consume', [ServiceBController::class, 'consume']);
Route::get('/metrics', [ServiceBController::class, 'metrics']);

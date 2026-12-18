<?php

use App\Http\Controllers\Api\V1\Auth\GuestAuthController;
use App\Http\Controllers\Api\V1\ProfilePhotoController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/guest', [GuestAuthController::class, 'store']);
Route::post('/auth/upgrade', [GuestAuthController::class, 'upgrade'])
    ->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me/photos', [ProfilePhotoController::class, 'index']);
    Route::post('/me/photos', [ProfilePhotoController::class, 'store']);
    Route::delete('/me/photos/{photo}', [ProfilePhotoController::class, 'destroy']);
});

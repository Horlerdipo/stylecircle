<?php

use App\Http\Controllers\Api\V1\Auth\GuestAuthController;
use App\Http\Controllers\Api\V1\ProfilePhotoController;
use App\Http\Controllers\Api\V1\VtoSessionController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/guest', [GuestAuthController::class, 'store']);
Route::post('/auth/upgrade', [GuestAuthController::class, 'upgrade'])
    ->middleware('auth:sanctum');

Route::get('/vto-sessions/{session}/image', [VtoSessionController::class, 'image'])
    ->middleware('signed')
    ->name('vto.image');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me/photos', [ProfilePhotoController::class, 'index']);
    Route::post('/me/photos', [ProfilePhotoController::class, 'store']);
    Route::delete('/me/photos/{photo}', [ProfilePhotoController::class, 'destroy']);

    Route::get('/vto-sessions/{session}', [VtoSessionController::class, 'show']);
});

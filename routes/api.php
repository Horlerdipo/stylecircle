<?php

use App\Http\Controllers\Api\V1\Auth\GuestAuthController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\ExtractController;
use App\Http\Controllers\Api\V1\GarmentController;
use App\Http\Controllers\Api\V1\GroupController;
use App\Http\Controllers\Api\V1\GroupJoinController;
use App\Http\Controllers\Api\V1\LookController;
use App\Http\Controllers\Api\V1\ProfilePhotoController;
use App\Http\Controllers\Api\V1\VoteController;
use App\Http\Controllers\Api\V1\VtoSessionController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/guest', [GuestAuthController::class, 'store']);
Route::post('/auth/upgrade', [GuestAuthController::class, 'upgrade'])
    ->middleware('auth:sanctum');

Route::get('/garments', [GarmentController::class, 'index']);

Route::get('/vto-sessions/{session}/image', [VtoSessionController::class, 'image'])
    ->middleware('signed')
    ->name('vto.image');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me/photos', [ProfilePhotoController::class, 'index']);
    Route::post('/me/photos', [ProfilePhotoController::class, 'store']);
    Route::delete('/me/photos/{photo}', [ProfilePhotoController::class, 'destroy']);

    Route::get('/vto-sessions/{session}', [VtoSessionController::class, 'show']);
    Route::post('/vto-sessions/{session}/share', [VtoSessionController::class, 'share']);

    Route::post('/groups/{group}/garments/{garment}/extract', [ExtractController::class, 'store'])
        ->middleware('idempotency');
    Route::get('/groups/{group}/vto-sessions', [ExtractController::class, 'index']);

    Route::post('/garments', [GarmentController::class, 'store']);

    Route::post('/groups', [GroupController::class, 'store']);
    Route::post('/groups/join', [GroupJoinController::class, 'store'])
        ->middleware('throttle:20,1');
    Route::get('/groups/{group}', [GroupController::class, 'show']);
    Route::get('/groups/{group}/events', [GroupController::class, 'events']);
    Route::get('/groups/{group}/looks', [LookController::class, 'index']);
    Route::post('/groups/{group}/looks', [LookController::class, 'store']);
    Route::post('/groups/{group}/looks/{look}/restore', [LookController::class, 'restore']);
    Route::get('/groups/{group}/tallies', [VoteController::class, 'index']);
    Route::put('/groups/{group}/garments/{garment}/vote', [VoteController::class, 'update']);
    Route::delete('/groups/{group}/garments/{garment}/vote', [VoteController::class, 'destroy']);
    Route::get('/groups/{group}/comments', [CommentController::class, 'index']);
    Route::post('/groups/{group}/comments', [CommentController::class, 'store'])
        ->middleware('throttle:30,1');
    Route::delete('/groups/{group}/comments/{comment}', [CommentController::class, 'destroy']);
    Route::patch('/groups/{group}', [GroupController::class, 'update']);
    Route::post('/groups/{group}/invite/rotate', [GroupController::class, 'rotateInvite']);
    Route::delete('/groups/{group}/members/{user}', [GroupController::class, 'destroyMember']);
    Route::post('/groups/{group}/members/{user}/approve', [GroupController::class, 'approveMember']);
    Route::post('/groups/{group}/members/{user}/reject', [GroupController::class, 'rejectMember']);
    Route::post('/groups/{group}/close', [GroupController::class, 'close']);
});

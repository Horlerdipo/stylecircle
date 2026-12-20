<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\GroupPageController;
use App\Http\Controllers\Web\JoinPageController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/c/{invite_code}', [JoinPageController::class, 'show'])->name('groups.join');

Route::middleware('auth')->group(function () {
    Route::get('/groups/new', [GroupPageController::class, 'create'])->name('groups.create');
    Route::get('/groups/{group}', [GroupPageController::class, 'board'])->name('groups.board');
    Route::get('/groups/{group}/outcome', [GroupPageController::class, 'outcome'])->name('groups.outcome');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

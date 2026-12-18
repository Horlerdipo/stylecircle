<?php

arch('controllers are thin')
    ->expect('App\Http\Controllers')
    ->not->toUse([
        'App\Jobs',
        'Illuminate\Support\Facades\DB',
        'Illuminate\Support\Facades\Http',
        'Illuminate\Support\Facades\Storage',
    ]);

arch('actions are use-case sized and final')
    ->expect('App\Actions')
    ->toBeFinal();

arch('jobs delegate to actions instead of touching models')
    ->expect('App\Jobs')
    ->not->toUse(['App\Models']);

arch('services stay infrastructure')
    ->expect('App\Services')
    ->not->toUse([
        'App\Http\Controllers',
        'Inertia\Inertia',
    ]);

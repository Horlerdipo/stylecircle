<?php

use Illuminate\Support\Facades\File;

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

test('actions take and return typed data, never arrays', function () {
    $files = File::allFiles(app_path('Actions'));

    foreach ($files as $file) {
        $class = 'App\\Actions\\'.str_replace(
            ['/', '.php'],
            ['\\', ''],
            $file->getRelativePathname(),
        );

        if (! class_exists($class)) {
            continue;
        }

        $method = new ReflectionMethod($class, 'handle');

        foreach ($method->getParameters() as $parameter) {
            $type = $parameter->getType();

            $this->assertFalse(
                $type === null || str_contains((string) $type, 'array'),
                "{$class}::handle() parameter \${$parameter->getName()} must be a typed non-array DTO",
            );
        }

        $return = $method->getReturnType();

        $this->assertFalse(
            $return === null || str_contains((string) $return, 'array'),
            "{$class}::handle() must return a typed non-array value",
        );
    }
});

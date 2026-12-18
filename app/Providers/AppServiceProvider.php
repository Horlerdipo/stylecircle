<?php

namespace App\Providers;

use App\Services\Clothsy\ClothsyClient;
use App\Services\Clothsy\ClothsyGateway;
use App\Services\Clothsy\FakeClothsyClient;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ClothsyGateway::class, function () {
            return config('services.clothsy.mock')
                ? new FakeClothsyClient
                : new ClothsyClient;
        });
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);
    }
}

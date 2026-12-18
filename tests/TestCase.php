<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Docker injects .env values into $_SERVER, and Laravel's Env repository
     * reads $_SERVER before getenv(). PHPUnit only overrides getenv()/$_ENV,
     * so tests running inside containers would otherwise boot with the local
     * environment (CSRF on, Redis sessions, Postgres). Copy the test values
     * over $_SERVER before the application boots.
     */
    protected function setUp(): void
    {
        $keys = [
            'APP_ENV',
            'BROADCAST_CONNECTION',
            'BCRYPT_ROUNDS',
            'CACHE_STORE',
            'DB_CONNECTION',
            'DB_DATABASE',
            'MAIL_MAILER',
            'QUEUE_CONNECTION',
            'SESSION_DRIVER',
        ];

        foreach ($keys as $key) {
            $value = getenv($key);

            if ($value !== false) {
                $_SERVER[$key] = $value;
                $_ENV[$key] = $value;
            }
        }

        parent::setUp();
    }
}

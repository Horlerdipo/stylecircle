<?php

use App\Support\TokenBucket;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::flush();
});

test('the bucket allows the configured starts per window and then blocks', function () {
    $bucket = new TokenBucket('test', 2, 60);

    expect($bucket->take())->toBeTrue()
        ->and($bucket->take())->toBeTrue()
        ->and($bucket->take())->toBeFalse();
});

test('a new window opens the bucket again', function () {
    $bucket = new TokenBucket('test', 1, 60);

    expect($bucket->take())->toBeTrue()
        ->and($bucket->take())->toBeFalse();

    $this->travel(61)->seconds();

    expect($bucket->take())->toBeTrue();
});

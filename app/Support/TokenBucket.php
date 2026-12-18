<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Global admission control for Clothsy try-on starts. Clothsy allows 12 per
 * minute per account; we run at 10 to keep headroom for retries.
 */
class TokenBucket
{
    public function __construct(
        private readonly string $name,
        private readonly int $limit,
        private readonly int $windowSeconds = 60,
    ) {}

    public static function clothsyStarts(): self
    {
        return new self('clothsy:starts', (int) config('services.clothsy.starts_per_minute', 10));
    }

    public function take(): bool
    {
        $window = (int) floor(now()->getTimestamp() / $this->windowSeconds);
        $key = "token-bucket:{$this->name}:{$window}";

        $count = Cache::increment($key);

        if ($count === 1) {
            Cache::put($key, 1, $this->windowSeconds * 2);
        }

        return $count <= $this->limit;
    }
}

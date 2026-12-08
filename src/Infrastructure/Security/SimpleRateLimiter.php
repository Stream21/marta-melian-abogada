<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

/**
 * Filesystem sliding-window counter (no Redis). Good enough for single VPS.
 */
final class SimpleRateLimiter
{
    public function __construct(private readonly string $storageDir)
    {
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0775, true);
        }
    }

    public function consume(string $key, int $limit, int $windowSeconds): bool
    {
        $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', $key) ?? 'key';
        $path = rtrim($this->storageDir, '/') . '/' . $safe . '.json';
        $now = time();
        $windowStart = $now - $windowSeconds;

        $hits = [];
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (\is_array($decoded)) {
                foreach ($decoded as $ts) {
                    if (\is_int($ts) && $ts >= $windowStart) {
                        $hits[] = $ts;
                    }
                }
            }
        }

        if (\count($hits) >= $limit) {
            return false;
        }

        $hits[] = $now;
        file_put_contents($path, json_encode($hits), \LOCK_EX);

        return true;
    }
}

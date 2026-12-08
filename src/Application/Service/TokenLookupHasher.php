<?php

declare(strict_types=1);

namespace App\Application\Service;

/**
 * HMAC lookup hash for portal access tokens and PII blind indexes.
 */
final class TokenLookupHasher
{
    public function __construct(
        private readonly string $searchIndexKeyBase64,
    ) {
    }

    public function hash(string $value): string
    {
        return hash_hmac('sha256', $value, $this->keyMaterial());
    }

    public function isConfigured(): bool
    {
        return '' !== trim($this->searchIndexKeyBase64);
    }

    private function keyMaterial(): string
    {
        if (!$this->isConfigured()) {
            // Dev fallback: still produce stable hashes from APP-less empty key marker.
            return 'dev-search-index-key-not-for-prod';
        }

        $raw = base64_decode($this->searchIndexKeyBase64, true);
        if (false === $raw || 32 !== \strlen($raw)) {
            throw new \RuntimeException('SEARCH_INDEX_KEY must be base64-encoded 32 bytes.');
        }

        return $raw;
    }
}

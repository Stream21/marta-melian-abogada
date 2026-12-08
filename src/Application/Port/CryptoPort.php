<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Envelope encryption for file blobs and optional field ciphertext.
 */
interface CryptoPort
{
    public function isEnabled(): bool;

    public function isEncryptedBlob(string $payload): bool;

    /**
     * @return string Binary blob (magic + header + ciphertext) or plaintext if crypto disabled
     */
    public function encrypt(string $plaintext): string;

    /**
     * Accepts plaintext (legacy) or encrypted blob.
     */
    public function decrypt(string $payload): string;

    public function keyVersion(): int;
}

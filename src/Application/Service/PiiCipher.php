<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Port\CryptoPort;

/**
 * Field-level envelope: stores "pii1:" + base64(encrypted blob).
 */
final class PiiCipher
{
    private const PREFIX = 'pii1:';

    public function __construct(private CryptoPort $crypto)
    {
    }

    public function isEnabled(): bool
    {
        return $this->crypto->isEnabled();
    }

    public function seal(string $plaintext): string
    {
        if (!$this->isEnabled() || '' === $plaintext) {
            return $plaintext;
        }
        if ($this->isSealed($plaintext)) {
            return $plaintext;
        }

        return self::PREFIX . base64_encode($this->crypto->encrypt($plaintext));
    }

    public function open(string $stored): string
    {
        if (!$this->isSealed($stored)) {
            return $stored;
        }
        $raw = base64_decode(substr($stored, \strlen(self::PREFIX)), true);
        if (false === $raw) {
            throw new \RuntimeException('Invalid PII ciphertext encoding.');
        }

        return $this->crypto->decrypt($raw);
    }

    public function isSealed(string $stored): bool
    {
        return str_starts_with($stored, self::PREFIX);
    }
}

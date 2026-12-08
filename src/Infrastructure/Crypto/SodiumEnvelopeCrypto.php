<?php

declare(strict_types=1);

namespace App\Infrastructure\Crypto;

use App\Application\Port\CryptoPort;

/**
 * Envelope: random DEK per blob, wrapped with KEK via XChaCha20-Poly1305.
 * On-disk format: BMENC1 | uint16BE headerLen | headerJson | ciphertext
 */
final class SodiumEnvelopeCrypto implements CryptoPort
{
    private const MAGIC = 'BMENC1';

    public function __construct(
        private readonly string $documentEncryptionKeyBase64,
        private readonly int $keyVersion = 1,
    ) {
    }

    public function isEnabled(): bool
    {
        return '' !== trim($this->documentEncryptionKeyBase64);
    }

    public function keyVersion(): int
    {
        return $this->keyVersion;
    }

    public function isEncryptedBlob(string $payload): bool
    {
        return str_starts_with($payload, self::MAGIC);
    }

    public function encrypt(string $plaintext): string
    {
        if (!$this->isEnabled()) {
            return $plaintext;
        }

        $kek = $this->kek();
        $dek = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES);
        $nonce = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plaintext, self::MAGIC, $nonce, $dek);

        $wrapNonce = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $wrappedDek = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($dek, 'dek', $wrapNonce, $kek);

        $header = json_encode([
            'v' => 1,
            'alg' => 'xchacha20poly1305',
            'kv' => $this->keyVersion,
            'n' => base64_encode($nonce),
            'wn' => base64_encode($wrapNonce),
            'dek' => base64_encode($wrappedDek),
        ], \JSON_THROW_ON_ERROR);

        $headerLen = \strlen($header);
        if ($headerLen > 65535) {
            throw new \RuntimeException('Crypto header too large.');
        }

        return self::MAGIC . pack('n', $headerLen) . $header . $ciphertext;
    }

    public function decrypt(string $payload): string
    {
        if (!$this->isEncryptedBlob($payload)) {
            return $payload;
        }

        if (!$this->isEnabled()) {
            throw new \RuntimeException('Encrypted blob requires DOCUMENT_ENCRYPTION_KEY.');
        }

        $offset = \strlen(self::MAGIC);
        if (\strlen($payload) < $offset + 2) {
            throw new \RuntimeException('Invalid encrypted blob.');
        }

        $headerLen = unpack('n', substr($payload, $offset, 2))[1];
        $offset += 2;
        $headerJson = substr($payload, $offset, $headerLen);
        $offset += $headerLen;
        $ciphertext = substr($payload, $offset);

        /** @var array{v?: int, n?: string, wn?: string, dek?: string} $header */
        $header = json_decode($headerJson, true, 512, \JSON_THROW_ON_ERROR);
        $nonce = base64_decode((string) ($header['n'] ?? ''), true);
        $wrapNonce = base64_decode((string) ($header['wn'] ?? ''), true);
        $wrappedDek = base64_decode((string) ($header['dek'] ?? ''), true);
        if (false === $nonce || false === $wrapNonce || false === $wrappedDek) {
            throw new \RuntimeException('Invalid encrypted blob header.');
        }

        $kek = $this->kek();
        $dek = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($wrappedDek, 'dek', $wrapNonce, $kek);
        if (false === $dek) {
            throw new \RuntimeException('Unable to unwrap DEK (wrong KEK?).');
        }

        $plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($ciphertext, self::MAGIC, $nonce, $dek);
        if (false === $plaintext) {
            throw new \RuntimeException('Unable to decrypt blob.');
        }

        return $plaintext;
    }

    private function kek(): string
    {
        $raw = base64_decode($this->documentEncryptionKeyBase64, true);
        if (false === $raw || \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES !== \strlen($raw)) {
            throw new \RuntimeException('DOCUMENT_ENCRYPTION_KEY must be base64-encoded 32 bytes.');
        }

        return $raw;
    }
}

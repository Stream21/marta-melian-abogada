<?php

declare(strict_types=1);

namespace App\Tests\Application\Service;

use App\Application\Service\PiiCipher;
use App\Infrastructure\Crypto\SodiumEnvelopeCrypto;
use PHPUnit\Framework\TestCase;

final class PiiCipherTest extends TestCase
{
    public function testSealOpenRoundTrip(): void
    {
        $crypto = new SodiumEnvelopeCrypto(base64_encode(random_bytes(32)), 1);
        $pii = new PiiCipher($crypto);

        $sealed = $pii->seal('12345678Z');
        self::assertTrue($pii->isSealed($sealed));
        self::assertSame('12345678Z', $pii->open($sealed));
        self::assertSame('plain', $pii->open('plain'));
    }
}

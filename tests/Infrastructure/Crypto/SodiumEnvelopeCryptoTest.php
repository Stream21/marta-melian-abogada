<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Crypto;

use App\Infrastructure\Crypto\SodiumEnvelopeCrypto;
use App\Infrastructure\Storage\ExpedienteFileStorage;
use App\Domain\ValueObject\ExpedienteId;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

final class SodiumEnvelopeCryptoTest extends TestCase
{
    public function testRoundTripAndLegacyPlaintext(): void
    {
        $key = base64_encode(random_bytes(32));
        $crypto = new SodiumEnvelopeCrypto($key, 1);

        $plain = 'contenido-sensible-' . bin2hex(random_bytes(8));
        $blob = $crypto->encrypt($plain);

        self::assertTrue($crypto->isEncryptedBlob($blob));
        self::assertNotSame($plain, $blob);
        self::assertSame($plain, $crypto->decrypt($blob));
        self::assertSame('legacy-clear', $crypto->decrypt('legacy-clear'));
    }

    public function testFileStorageTransparentEncryption(): void
    {
        $key = base64_encode(random_bytes(32));
        $crypto = new SodiumEnvelopeCrypto($key, 1);
        $tmp = sys_get_temp_dir() . '/bufete-crypto-' . bin2hex(random_bytes(4));
        mkdir($tmp . '/var/expedientes', 0777, true);

        $storage = new ExpedienteFileStorage($tmp, $crypto);
        $id = new ExpedienteId(Uuid::uuid4()->toString());
        $relative = $storage->savePdf($id, 'demo.pdf', '%PDF-fake-content');

        $onDisk = (string) file_get_contents($tmp . '/' . $relative);
        self::assertTrue($crypto->isEncryptedBlob($onDisk));
        self::assertSame('%PDF-fake-content', $storage->readRelativePath($relative));

        // cleanup
        @unlink($tmp . '/' . $relative);
        @rmdir($tmp . '/var/expedientes/' . $id->value());
        @rmdir($tmp . '/var/expedientes');
        @rmdir($tmp . '/var');
        @rmdir($tmp);
    }
}

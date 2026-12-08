<?php

declare(strict_types=1);

namespace App\Tests\Application\Service;

use App\Application\Service\AssertExpedienteOperativo;
use App\Domain\Entity\EstadoExpediente;
use App\Domain\Entity\Expediente;
use App\Domain\ValueObject\ExpedienteId;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

final class AssertExpedienteOperativoTest extends TestCase
{
    public function testAllowsAbierto(): void
    {
        $assert = new AssertExpedienteOperativo();
        $exp = new Expediente(
            new ExpedienteId(Uuid::uuid4()->toString()),
            'EXP-2026/0001',
            'Test',
            EstadoExpediente::Abierto,
            new \DateTimeImmutable(),
        );

        $assert($exp);
        $this->addToAssertionCount(1);
    }

    public function testRejectsCancelado(): void
    {
        $assert = new AssertExpedienteOperativo();
        $exp = new Expediente(
            new ExpedienteId(Uuid::uuid4()->toString()),
            'EXP-2026/0002',
            'Test',
            EstadoExpediente::Cancelado,
            new \DateTimeImmutable(),
        );

        $this->expectException(\InvalidArgumentException::class);
        $assert($exp);
    }
}

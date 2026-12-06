<?php

declare(strict_types=1);

namespace App\Tests\Application\Service;

use App\Application\Service\RequerimientosProgresoCalculator;
use App\Domain\Entity\EstadoDocumentoEntregado;
use App\Domain\Entity\ExpedienteDocumentoEntregado;
use App\Domain\Entity\ExpedienteDocumentoRequerido;
use App\Domain\Entity\OrigenDocumentoRequeridoExpediente;
use App\Domain\Entity\SubidoPorDocumento;
use App\Domain\Entity\TipoDocumentoRequerido;
use App\Domain\ValueObject\ExpedienteDocumentoRequeridoId;
use App\Domain\ValueObject\ExpedienteId;
use PHPUnit\Framework\TestCase;

final class RequerimientosProgresoCalculatorTest extends TestCase
{
    public function testDocumentacionListoRequiresAllChecklistValidated(): void
    {
        $calculator = new RequerimientosProgresoCalculator();
        $expId = new ExpedienteId('aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa');
        $doc1 = $this->doc('11111111111111111111111111111111', $expId, 'Pasaporte');
        $doc2 = $this->doc('22222222222222222222222222222222', $expId, 'Empadronamiento');

        $entrega1 = $this->entrega('e1', $expId, $doc1->id(), EstadoDocumentoEntregado::Validado);
        $progresoParcial = $calculator->calcular([$doc1, $doc2], [
            $doc1->id()->value() => $entrega1,
        ]);

        self::assertFalse($progresoParcial['documentacionListo']);
        self::assertSame(2, $progresoParcial['obligatorios']);
        self::assertSame(1, $progresoParcial['validados']);

        $entrega2 = $this->entrega('e2', $expId, $doc2->id(), EstadoDocumentoEntregado::Validado);
        $progresoOk = $calculator->calcular([$doc1, $doc2], [
            $doc1->id()->value() => $entrega1,
            $doc2->id()->value() => $entrega2,
        ]);

        self::assertTrue($progresoOk['documentacionListo']);
        self::assertTrue($progresoOk['todosObligatoriosValidados']);
    }

    public function testEmptyChecklistIsNotReady(): void
    {
        $calculator = new RequerimientosProgresoCalculator();
        $progreso = $calculator->calcular([], []);

        self::assertFalse($progreso['documentacionListo']);
        self::assertSame(0, $progreso['total']);
    }

    private function doc(string $id, ExpedienteId $expedienteId, string $nombre): ExpedienteDocumentoRequerido
    {
        return new ExpedienteDocumentoRequerido(
            new ExpedienteDocumentoRequeridoId($id),
            $expedienteId,
            $nombre,
            '',
            true,
            TipoDocumentoRequerido::Individual,
            1,
            0,
            OrigenDocumentoRequeridoExpediente::Servicio,
        );
    }

    private function entrega(
        string $id,
        ExpedienteId $expedienteId,
        ExpedienteDocumentoRequeridoId $docId,
        EstadoDocumentoEntregado $estado,
    ): ExpedienteDocumentoEntregado {
        return new ExpedienteDocumentoEntregado(
            $id,
            $expedienteId,
            null,
            $docId,
            '',
            $estado,
            new \DateTimeImmutable('now'),
            null,
            SubidoPorDocumento::Cliente,
        );
    }
}

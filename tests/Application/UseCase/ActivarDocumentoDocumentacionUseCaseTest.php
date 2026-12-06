<?php

declare(strict_types=1);

namespace App\Tests\Application\UseCase;

use App\Application\Service\RequerimientosDuplicadosService;
use App\Application\UseCase\ActivarDocumentoDocumentacionUseCase;
use App\Domain\Entity\EstadoExpediente;
use App\Domain\Entity\Expediente;
use App\Domain\Entity\ExpedienteDocumentoRequerido;
use App\Domain\Entity\FaseDocumentoTramite;
use App\Domain\Entity\FaseNegocioExpediente;
use App\Domain\Entity\OrigenDocumentoRequeridoExpediente;
use App\Domain\Entity\ServicioDocumentoRequerido;
use App\Domain\Entity\TipoDocumentoRequerido;
use App\Domain\Repository\ExpedienteDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\ExpedienteRepositoryInterface;
use App\Domain\Repository\ServicioDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\TramiteDocumentoRequeridoRepositoryInterface;
use App\Domain\ValueObject\ExpedienteDocumentoRequeridoId;
use App\Domain\ValueObject\ExpedienteId;
use App\Domain\ValueObject\ServicioDocumentoRequeridoId;
use App\Domain\ValueObject\ServicioId;
use PHPUnit\Framework\TestCase;

final class ActivarDocumentoDocumentacionUseCaseTest extends TestCase
{
    public function testActivaDocumentoDisponibleDesdeServicio(): void
    {
        $expedienteId = new ExpedienteId('aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa');
        $servicioId = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';
        $plantillaId = new ServicioDocumentoRequeridoId('cccccccccccccccccccccccccccccccc');

        $expediente = new Expediente(
            $expedienteId,
            'EXP-TEST',
            'Test',
            EstadoExpediente::Abierto,
            new \DateTimeImmutable('2026-01-01'),
            servicioId: $servicioId,
            faseNegocio: FaseNegocioExpediente::Documentacion,
        );

        $plantilla = new ServicioDocumentoRequerido(
            $plantillaId,
            new ServicioId($servicioId),
            FaseDocumentoTramite::DocumentosCliente,
            'Certificado de empadronamiento',
            'Disponible',
            false,
            TipoDocumentoRequerido::Individual,
            1,
            ['pdf'],
            5,
        );

        $expedienteRepo = $this->createMock(ExpedienteRepositoryInterface::class);
        $expedienteRepo->method('findById')->willReturn($expediente);

        $checklistRepo = $this->createMock(ExpedienteDocumentoRequeridoRepositoryInterface::class);
        $checklistRepo->method('findByExpediente')->willReturn([]);
        $saved = null;
        $checklistRepo->expects(self::once())
            ->method('save')
            ->with(self::callback(function (ExpedienteDocumentoRequerido $doc) use (&$saved, $plantillaId): bool {
                $saved = $doc;
                self::assertTrue($doc->obligatorio());
                self::assertSame(OrigenDocumentoRequeridoExpediente::Servicio, $doc->origen());
                self::assertSame($plantillaId->value(), $doc->servicioDocumentoRequeridoId()?->value());
                self::assertSame('Certificado de empadronamiento', $doc->nombre());

                return true;
            }));

        $servicioRepo = $this->createMock(ServicioDocumentoRequeridoRepositoryInterface::class);
        $servicioRepo->method('findByServicioId')->willReturn([$plantilla]);

        $tramiteRepo = $this->createMock(TramiteDocumentoRequeridoRepositoryInterface::class);
        $duplicados = new RequerimientosDuplicadosService(
            $checklistRepo,
            $this->createMock(\App\Domain\Repository\ExpedienteDocumentoRepositoryInterface::class),
            $servicioRepo,
            $tramiteRepo,
        );

        $useCase = new ActivarDocumentoDocumentacionUseCase(
            $expedienteRepo,
            $checklistRepo,
            $servicioRepo,
            $tramiteRepo,
            $duplicados,
        );

        $id = $useCase($expedienteId->value(), $plantillaId->value(), null);
        self::assertNotSame('', $id);
        self::assertInstanceOf(ExpedienteDocumentoRequerido::class, $saved);
    }

    public function testIdempotenteSiYaExistePorFk(): void
    {
        $expedienteId = new ExpedienteId('aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa');
        $servicioId = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';
        $plantillaId = new ServicioDocumentoRequeridoId('cccccccccccccccccccccccccccccccc');
        $existenteId = 'dddddddddddddddddddddddddddddddd';

        $expediente = new Expediente(
            $expedienteId,
            'EXP-TEST',
            'Test',
            EstadoExpediente::Abierto,
            new \DateTimeImmutable('2026-01-01'),
            servicioId: $servicioId,
            faseNegocio: FaseNegocioExpediente::Documentacion,
        );

        $existente = new ExpedienteDocumentoRequerido(
            new ExpedienteDocumentoRequeridoId($existenteId),
            $expedienteId,
            'Certificado',
            '',
            true,
            TipoDocumentoRequerido::Individual,
            1,
            0,
            OrigenDocumentoRequeridoExpediente::Servicio,
            null,
            $plantillaId,
        );

        $expedienteRepo = $this->createMock(ExpedienteRepositoryInterface::class);
        $expedienteRepo->method('findById')->willReturn($expediente);

        $checklistRepo = $this->createMock(ExpedienteDocumentoRequeridoRepositoryInterface::class);
        $checklistRepo->method('findByExpediente')->willReturn([$existente]);
        $checklistRepo->expects(self::never())->method('save');

        $servicioRepo = $this->createMock(ServicioDocumentoRequeridoRepositoryInterface::class);
        $tramiteRepo = $this->createMock(TramiteDocumentoRequeridoRepositoryInterface::class);
        $duplicados = new RequerimientosDuplicadosService(
            $checklistRepo,
            $this->createMock(\App\Domain\Repository\ExpedienteDocumentoRepositoryInterface::class),
            $servicioRepo,
            $tramiteRepo,
        );

        $useCase = new ActivarDocumentoDocumentacionUseCase(
            $expedienteRepo,
            $checklistRepo,
            $servicioRepo,
            $tramiteRepo,
            $duplicados,
        );

        self::assertSame($existenteId, $useCase($expedienteId->value(), $plantillaId->value(), null));
    }
}

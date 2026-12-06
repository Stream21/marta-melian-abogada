<?php

declare(strict_types=1);

namespace App\Tests\Application\UseCase;

use App\Application\Port\ExpedienteFileStoragePort;
use App\Application\Service\DocumentacionChecklistClasificador;
use App\Application\UseCase\QuitarDocumentoDocumentacionUseCase;
use App\Domain\Entity\EstadoExpediente;
use App\Domain\Entity\Expediente;
use App\Domain\Entity\ExpedienteDocumentoRequerido;
use App\Domain\Entity\FaseDocumentoTramite;
use App\Domain\Entity\FaseNegocioExpediente;
use App\Domain\Entity\OrigenDocumentoRequeridoExpediente;
use App\Domain\Entity\ServicioDocumentoRequerido;
use App\Domain\Entity\TipoDocumentoRequerido;
use App\Domain\Repository\ExpedienteDocumentoArchivoRepositoryInterface;
use App\Domain\Repository\ExpedienteDocumentoRepositoryInterface;
use App\Domain\Repository\ExpedienteDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\ExpedienteRepositoryInterface;
use App\Domain\Repository\ServicioDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\TramiteDocumentoRequeridoRepositoryInterface;
use App\Domain\ValueObject\ExpedienteDocumentoRequeridoId;
use App\Domain\ValueObject\ExpedienteId;
use App\Domain\ValueObject\ServicioDocumentoRequeridoId;
use App\Domain\ValueObject\ServicioId;
use PHPUnit\Framework\TestCase;

final class QuitarDocumentoDocumentacionUseCaseTest extends TestCase
{
    public function testEliminaDocumentoAnadidoSinAdjuntos(): void
    {
        $expedienteId = new ExpedienteId('aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa');
        $docId = new ExpedienteDocumentoRequeridoId('bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb');
        $expediente = $this->expedienteDocumentacion($expedienteId);

        $doc = new ExpedienteDocumentoRequerido(
            $docId,
            $expedienteId,
            'Doc manual',
            '',
            true,
            TipoDocumentoRequerido::Individual,
            1,
            0,
            OrigenDocumentoRequeridoExpediente::Manual,
        );

        $expedienteRepo = $this->createMock(ExpedienteRepositoryInterface::class);
        $expedienteRepo->method('findById')->willReturn($expediente);

        $requeridoRepo = $this->createMock(ExpedienteDocumentoRequeridoRepositoryInterface::class);
        $requeridoRepo->method('findById')->willReturn($doc);
        $requeridoRepo->expects(self::once())->method('delete')->with($docId);

        $entregadoRepo = $this->createMock(ExpedienteDocumentoRepositoryInterface::class);
        $entregadoRepo->method('findByExpedienteAndExpedienteDocumento')->willReturn(null);
        $entregadoRepo->expects(self::never())->method('deleteById');

        $useCase = $this->buildUseCase($expedienteRepo, $requeridoRepo, $entregadoRepo);
        $useCase($expedienteId->value(), $docId->value());
    }

    public function testRechazaQuitarObligatorioBaseline(): void
    {
        $expedienteId = new ExpedienteId('aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa');
        $docId = new ExpedienteDocumentoRequeridoId('bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb');
        $servicioId = 'cccccccccccccccccccccccccccccccc';
        $plantillaId = new ServicioDocumentoRequeridoId('dddddddddddddddddddddddddddddddd');
        $expediente = $this->expedienteDocumentacion($expedienteId, $servicioId);

        $doc = new ExpedienteDocumentoRequerido(
            $docId,
            $expedienteId,
            'Pasaporte',
            '',
            true,
            TipoDocumentoRequerido::Individual,
            1,
            0,
            OrigenDocumentoRequeridoExpediente::Servicio,
            null,
            $plantillaId,
        );

        $plantilla = new ServicioDocumentoRequerido(
            $plantillaId,
            new ServicioId($servicioId),
            FaseDocumentoTramite::DocumentosCliente,
            'Pasaporte',
            '',
            true,
            TipoDocumentoRequerido::Individual,
            1,
            ['pdf'],
            0,
        );

        $expedienteRepo = $this->createMock(ExpedienteRepositoryInterface::class);
        $expedienteRepo->method('findById')->willReturn($expediente);

        $requeridoRepo = $this->createMock(ExpedienteDocumentoRequeridoRepositoryInterface::class);
        $requeridoRepo->method('findById')->willReturn($doc);
        $requeridoRepo->expects(self::never())->method('delete');

        $entregadoRepo = $this->createMock(ExpedienteDocumentoRepositoryInterface::class);

        $servicioRepo = $this->createMock(ServicioDocumentoRequeridoRepositoryInterface::class);
        $servicioRepo->method('findByServicioId')->willReturn([$plantilla]);

        $useCase = $this->buildUseCase(
            $expedienteRepo,
            $requeridoRepo,
            $entregadoRepo,
            $servicioRepo,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('obligatorio');
        $useCase($expedienteId->value(), $docId->value());
    }

    public function testDejaDeSolicitarDocumentoDePlantillaNoBaseline(): void
    {
        $expedienteId = new ExpedienteId('aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa');
        $docId = new ExpedienteDocumentoRequeridoId('bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb');
        $servicioId = 'cccccccccccccccccccccccccccccccc';
        $plantillaId = new ServicioDocumentoRequeridoId('dddddddddddddddddddddddddddddddd');
        $expediente = $this->expedienteDocumentacion($expedienteId, $servicioId);

        $doc = new ExpedienteDocumentoRequerido(
            $docId,
            $expedienteId,
            'Empadronamiento',
            '',
            true,
            TipoDocumentoRequerido::Individual,
            1,
            3,
            OrigenDocumentoRequeridoExpediente::Servicio,
            null,
            $plantillaId,
        );

        $plantilla = new ServicioDocumentoRequerido(
            $plantillaId,
            new ServicioId($servicioId),
            FaseDocumentoTramite::DocumentosCliente,
            'Empadronamiento',
            '',
            false,
            TipoDocumentoRequerido::Individual,
            1,
            ['pdf'],
            5,
        );

        $expedienteRepo = $this->createMock(ExpedienteRepositoryInterface::class);
        $expedienteRepo->method('findById')->willReturn($expediente);

        $requeridoRepo = $this->createMock(ExpedienteDocumentoRequeridoRepositoryInterface::class);
        $requeridoRepo->method('findById')->willReturn($doc);
        $requeridoRepo->expects(self::once())->method('delete')->with($docId);

        $entregadoRepo = $this->createMock(ExpedienteDocumentoRepositoryInterface::class);
        $entregadoRepo->method('findByExpedienteAndExpedienteDocumento')->willReturn(null);

        $servicioRepo = $this->createMock(ServicioDocumentoRequeridoRepositoryInterface::class);
        $servicioRepo->method('findByServicioId')->willReturn([$plantilla]);

        $useCase = $this->buildUseCase(
            $expedienteRepo,
            $requeridoRepo,
            $entregadoRepo,
            $servicioRepo,
        );

        $useCase($expedienteId->value(), $docId->value());
    }

    private function expedienteDocumentacion(ExpedienteId $id, ?string $servicioId = null): Expediente
    {
        return new Expediente(
            $id,
            'EXP-TEST',
            'Test',
            EstadoExpediente::Abierto,
            new \DateTimeImmutable('2026-01-01'),
            servicioId: $servicioId,
            faseNegocio: FaseNegocioExpediente::Documentacion,
        );
    }

    private function buildUseCase(
        ExpedienteRepositoryInterface $expedienteRepo,
        ExpedienteDocumentoRequeridoRepositoryInterface $requeridoRepo,
        ExpedienteDocumentoRepositoryInterface $entregadoRepo,
        ?ServicioDocumentoRequeridoRepositoryInterface $servicioRepo = null,
    ): QuitarDocumentoDocumentacionUseCase {
        $servicioRepo ??= $this->createMock(ServicioDocumentoRequeridoRepositoryInterface::class);
        $tramiteRepo = $this->createMock(TramiteDocumentoRequeridoRepositoryInterface::class);
        $archivoRepo = $this->createMock(ExpedienteDocumentoArchivoRepositoryInterface::class);
        $fileStorage = $this->createMock(ExpedienteFileStoragePort::class);
        $clasificador = new DocumentacionChecklistClasificador($servicioRepo, $tramiteRepo);

        return new QuitarDocumentoDocumentacionUseCase(
            $expedienteRepo,
            $requeridoRepo,
            $entregadoRepo,
            $archivoRepo,
            $fileStorage,
            $clasificador,
        );
    }
}

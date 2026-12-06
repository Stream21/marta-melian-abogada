<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Application\Port\ExpedienteFileStoragePort;
use App\Application\Service\DocumentacionChecklistClasificador;
use App\Domain\Entity\FaseNegocioExpediente;
use App\Domain\Repository\ExpedienteDocumentoArchivoRepositoryInterface;
use App\Domain\Repository\ExpedienteDocumentoRepositoryInterface;
use App\Domain\Repository\ExpedienteDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\ExpedienteRepositoryInterface;
use App\Domain\ValueObject\ExpedienteDocumentoRequeridoId;
use App\Domain\ValueObject\ExpedienteId;

/**
 * Quita un documento del checklist (dejar de solicitar / eliminar añadido).
 * Los obligatorios de plantilla (activo_por_defecto) no se pueden quitar.
 * Si hay adjuntos, se eliminan en disco y en BD.
 */
final class QuitarDocumentoDocumentacionUseCase
{
    public function __construct(
        private ExpedienteRepositoryInterface $expedienteRepository,
        private ExpedienteDocumentoRequeridoRepositoryInterface $documentoRequeridoRepository,
        private ExpedienteDocumentoRepositoryInterface $documentoEntregadoRepository,
        private ExpedienteDocumentoArchivoRepositoryInterface $archivoRepository,
        private ExpedienteFileStoragePort $fileStorage,
        private DocumentacionChecklistClasificador $clasificador,
    ) {
    }

    public function __invoke(string $expedienteId, string $docId): void
    {
        $id = new ExpedienteId($expedienteId);
        $expediente = $this->expedienteRepository->findById($id);
        if (null === $expediente) {
            throw new \InvalidArgumentException('Expediente no encontrado.');
        }

        if (FaseNegocioExpediente::Documentacion !== $expediente->faseNegocio()) {
            throw new \InvalidArgumentException('El expediente no está en fase de documentación.');
        }

        $docReqId = new ExpedienteDocumentoRequeridoId($docId);
        $doc = $this->documentoRequeridoRepository->findById($docReqId);
        if (null === $doc || $doc->expedienteId()->value() !== $id->value()) {
            throw new \InvalidArgumentException('Documento no encontrado en el expediente.');
        }

        $meta = $this->clasificador->clasificar($doc, $expediente->servicioId(), $expediente->tramiteId());
        if (!$meta['puedeQuitar']) {
            throw new \InvalidArgumentException(
                'Este documento es obligatorio del servicio/trámite y no se puede quitar.',
            );
        }

        $entrega = $this->documentoEntregadoRepository->findByExpedienteAndExpedienteDocumento($id, $docReqId);
        if (null !== $entrega) {
            $this->eliminarAdjuntos($entrega->id(), $entrega->archivoPath());
            $this->documentoEntregadoRepository->deleteById($entrega->id());
        }

        $this->documentoRequeridoRepository->delete($docReqId);
    }

    private function eliminarAdjuntos(string $entregadoId, string $legacyPath): void
    {
        foreach ($this->archivoRepository->findByEntregadoId($entregadoId) as $archivo) {
            $this->eliminarArchivoFisico($archivo->archivoPath());
        }

        if ('' !== trim($legacyPath)) {
            $this->eliminarArchivoFisico($legacyPath);
        }

        $this->archivoRepository->deleteByEntregadoId($entregadoId);
    }

    private function eliminarArchivoFisico(string $relativePath): void
    {
        if ('' === trim($relativePath)) {
            return;
        }

        try {
            $absolute = $this->fileStorage->getAbsolutePath($relativePath);
        } catch (\Throwable) {
            return;
        }

        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }
}

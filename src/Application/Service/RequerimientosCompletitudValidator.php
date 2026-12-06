<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity\EstadoDocumentoEntregado;
use App\Domain\Entity\EstadoFaseExpediente;
use App\Domain\Repository\ExpedienteDocumentoRepositoryInterface;
use App\Domain\Repository\ExpedienteDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\ExpedienteRepositoryInterface;
use App\Domain\ValueObject\ExpedienteId;

final class RequerimientosCompletitudValidator
{
    public function __construct(
        private ExpedienteDocumentoRequeridoRepositoryInterface $documentoRequeridoRepository,
        private ExpedienteDocumentoRepositoryInterface $documentoEntregadoRepository,
        private ExpedienteRepositoryInterface $expedienteRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function resumen(ExpedienteId $expedienteId): array
    {
        $entregas = [];
        foreach ($this->documentoEntregadoRepository->findByExpediente($expedienteId) as $entrega) {
            $docReqId = $entrega->expedienteDocumentoRequeridoId();
            if (null !== $docReqId) {
                $entregas[$docReqId->value()] = $entrega;
            }
        }

        $documentos = $this->documentoRequeridoRepository->findByExpediente($expedienteId);
        $total = count($documentos);
        $validados = 0;
        $pendientesEntrega = 0;
        $enRevision = 0;
        $rechazados = 0;

        foreach ($documentos as $doc) {
            $estado = ($entregas[$doc->id()->value()] ?? null)?->estado()->value
                ?? EstadoDocumentoEntregado::Pendiente->value;
            match ($estado) {
                EstadoDocumentoEntregado::Validado->value => ++$validados,
                EstadoDocumentoEntregado::Entregado->value => ++$enRevision,
                EstadoDocumentoEntregado::Rechazado->value => ++$rechazados,
                default => ++$pendientesEntrega,
            };
        }

        $todosValidados = $total > 0 && $validados === $total;
        $ningunoEnRevision = 0 === $enRevision;
        $documentacionListo = $todosValidados && $ningunoEnRevision;

        $expediente = $this->expedienteRepository->findById($expedienteId);
        if ($documentacionListo && null !== $expediente
            && EstadoFaseExpediente::DocumentacionListo !== $expediente->estadoFase()) {
            $this->expedienteRepository->save(
                $expediente->withEstadoFase(EstadoFaseExpediente::DocumentacionListo)->touchEstadoCambio(),
            );
        }

        return [
            'total' => $total,
            'obligatorios' => $total,
            'validados' => $validados,
            'pendientesEntrega' => $pendientesEntrega,
            'enRevision' => $enRevision,
            'rechazados' => $rechazados,
            'todosObligatoriosValidados' => $todosValidados,
            'ningunoEnRevision' => $ningunoEnRevision,
            'documentacionListo' => $documentacionListo,
        ];
    }
}

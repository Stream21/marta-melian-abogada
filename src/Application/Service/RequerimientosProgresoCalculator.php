<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity\ActorResponsableDocumento;
use App\Domain\Entity\EstadoDocumentoEntregado;
use App\Domain\Entity\ExpedienteDocumentoEntregado;
use App\Domain\Entity\ExpedienteDocumentoRequerido;
use App\Domain\Entity\SubidoPorDocumento;

final class RequerimientosProgresoCalculator
{
    /**
     * Checklist activo: todos los documentos instanciados bloquean el avance.
     *
     * @param ExpedienteDocumentoRequerido[] $documentos
     * @param array<string, ExpedienteDocumentoEntregado> $entregasPorDocId
     *
     * @return array{
     *   total: int,
     *   obligatorios: int,
     *   validados: int,
     *   pendientesEntrega: int,
     *   enRevision: int,
     *   rechazados: int,
     *   todosObligatoriosValidados: bool,
     *   ningunoEnRevision: bool,
     *   documentacionListo: bool
     * }
     */
    public function calcular(array $documentos, array $entregasPorDocId): array
    {
        $total = count($documentos);
        $validados = 0;
        $pendientesEntrega = 0;
        $enRevision = 0;
        $rechazados = 0;

        foreach ($documentos as $doc) {
            $entrega = $entregasPorDocId[$doc->id()->value()] ?? null;
            $estado = $entrega?->estado() ?? EstadoDocumentoEntregado::Pendiente;

            match ($estado) {
                EstadoDocumentoEntregado::Validado => ++$validados,
                EstadoDocumentoEntregado::Entregado => ++$enRevision,
                EstadoDocumentoEntregado::Rechazado => ++$rechazados,
                default => ++$pendientesEntrega,
            };
        }

        $todosValidados = $total > 0 && $validados === $total;
        $ningunoEnRevision = 0 === $enRevision;

        return [
            'total' => $total,
            // Compat API: "obligatorios" = documentos del checklist activo.
            'obligatorios' => $total,
            'validados' => $validados,
            'pendientesEntrega' => $pendientesEntrega,
            'enRevision' => $enRevision,
            'rechazados' => $rechazados,
            'todosObligatoriosValidados' => $todosValidados,
            'ningunoEnRevision' => $ningunoEnRevision,
            'documentacionListo' => $todosValidados && $ningunoEnRevision,
        ];
    }

    public function estadoLabel(
        EstadoDocumentoEntregado $estado,
        SubidoPorDocumento $subidoPor,
        ?ActorResponsableDocumento $responsableActual = null,
    ): string {
        if (
            EstadoDocumentoEntregado::Pendiente === $estado
            && ActorResponsableDocumento::Abogado === $responsableActual
        ) {
            return 'A cargo del abogado';
        }

        return match ($estado) {
            EstadoDocumentoEntregado::Validado => SubidoPorDocumento::Abogado === $subidoPor
                ? 'Aportado por el abogado'
                : 'Validado',
            EstadoDocumentoEntregado::Entregado => 'Pendiente de revisión',
            EstadoDocumentoEntregado::Rechazado => 'Devuelto al cliente',
            default => 'Pendiente de entrega',
        };
    }
}

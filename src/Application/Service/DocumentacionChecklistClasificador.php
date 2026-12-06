<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity\ExpedienteDocumentoRequerido;
use App\Domain\Entity\OrigenDocumentoRequeridoExpediente;
use App\Domain\Repository\ServicioDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\TramiteDocumentoRequeridoRepositoryInterface;
use App\Domain\ValueObject\ServicioId;
use App\Domain\ValueObject\TramiteId;

/**
 * Clasifica ítems del checklist de documentación: obligatorio (baseline),
 * solicitado (desde documentos disponibles) o añadido a mano.
 */
final class DocumentacionChecklistClasificador
{
    public function __construct(
        private ServicioDocumentoRequeridoRepositoryInterface $servicioDocumentoRepository,
        private TramiteDocumentoRequeridoRepositoryInterface $tramiteDocumentoRepository,
    ) {
    }

    /**
     * @return array{
     *   checklistOrigen: 'obligatorio'|'solicitado'|'anadido',
     *   checklistOrigenLabel: string,
     *   puedeQuitar: bool,
     *   quitarAccion: 'dejar_de_solicitar'|'eliminar'|null
     * }
     */
    public function clasificar(ExpedienteDocumentoRequerido $doc, ?string $servicioId, ?string $tramiteId): array
    {
        if (OrigenDocumentoRequeridoExpediente::Manual === $doc->origen()) {
            return [
                'checklistOrigen' => 'anadido',
                'checklistOrigenLabel' => 'Añadido',
                'puedeQuitar' => true,
                'quitarAccion' => 'eliminar',
            ];
        }

        if ($this->esBaselinePlantilla($doc, $servicioId, $tramiteId)) {
            return [
                'checklistOrigen' => 'obligatorio',
                'checklistOrigenLabel' => 'Obligatorio',
                'puedeQuitar' => false,
                'quitarAccion' => null,
            ];
        }

        return [
            'checklistOrigen' => 'solicitado',
            'checklistOrigenLabel' => 'Solicitado',
            'puedeQuitar' => true,
            'quitarAccion' => 'dejar_de_solicitar',
        ];
    }

    private function esBaselinePlantilla(
        ExpedienteDocumentoRequerido $doc,
        ?string $servicioId,
        ?string $tramiteId,
    ): bool {
        if (OrigenDocumentoRequeridoExpediente::Servicio === $doc->origen()) {
            $ref = $doc->servicioDocumentoRequeridoId();
            if (null === $ref || null === $servicioId || '' === $servicioId) {
                return false;
            }

            foreach ($this->servicioDocumentoRepository->findByServicioId(new ServicioId($servicioId)) as $plantilla) {
                if ($plantilla->id()->value() === $ref->value()) {
                    return $plantilla->activoPorDefecto();
                }
            }

            return false;
        }

        if (OrigenDocumentoRequeridoExpediente::Tramite === $doc->origen()) {
            $ref = $doc->tramiteDocumentoRequeridoId();
            if (null === $ref || null === $tramiteId || '' === $tramiteId) {
                return false;
            }

            foreach ($this->tramiteDocumentoRepository->findByTramiteId(new TramiteId($tramiteId)) as $plantilla) {
                if ($plantilla->id()->value() === $ref->value()) {
                    return $plantilla->activoPorDefecto();
                }
            }

            return false;
        }

        return false;
    }
}

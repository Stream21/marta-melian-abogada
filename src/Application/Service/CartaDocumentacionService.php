<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity\Expediente;
use App\Domain\Entity\ExpedienteDocumentoRequerido;
use App\Domain\Entity\FaseDocumentoTramite;
use App\Domain\Entity\OrigenDocumentoRequeridoExpediente;
use App\Domain\Repository\ServicioDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\TramiteDocumentoRequeridoRepositoryInterface;
use App\Domain\ValueObject\ServicioId;
use App\Domain\ValueObject\TramiteId;

/**
 * Lista documentos de plantilla (activo_por_defecto=false) aún no solicitados en el expediente.
 */
final class CartaDocumentacionService
{
    public function __construct(
        private ServicioDocumentoRequeridoRepositoryInterface $servicioDocumentoRepository,
        private TramiteDocumentoRequeridoRepositoryInterface $tramiteDocumentoRepository,
        private RequerimientosDuplicadosService $duplicadosService,
    ) {
    }

    /**
     * @param list<ExpedienteDocumentoRequerido> $checklist
     *
     * @return list<array<string, mixed>>
     */
    public function disponibles(Expediente $expediente, array $checklist): array
    {
        $activadosServicio = [];
        $activadosTramite = [];
        $nombresActivos = [];
        $clavesActivas = [];

        foreach ($checklist as $doc) {
            $nombresActivos[$this->duplicadosService->normalizarNombre($doc->nombre())] = true;
            $clave = $this->duplicadosService->claveSemantica($doc->nombre());
            if (null !== $clave) {
                $clavesActivas[$clave] = true;
            }

            if (OrigenDocumentoRequeridoExpediente::Servicio === $doc->origen()) {
                $ref = $doc->servicioDocumentoRequeridoId();
                if (null !== $ref) {
                    $activadosServicio[$ref->value()] = true;
                }
            }
            if (OrigenDocumentoRequeridoExpediente::Tramite === $doc->origen()) {
                $ref = $doc->tramiteDocumentoRequeridoId();
                if (null !== $ref) {
                    $activadosTramite[$ref->value()] = true;
                }
            }
        }

        $carta = [];
        $nombresServicioCarta = [];
        $clavesServicioCarta = [];

        $servicioId = $expediente->servicioId();
        if (null !== $servicioId && '' !== $servicioId) {
            foreach ($this->servicioDocumentoRepository->findByServicioId(new ServicioId($servicioId)) as $doc) {
                if (FaseDocumentoTramite::DocumentosCliente !== $doc->fase()) {
                    continue;
                }
                if ($doc->activoPorDefecto()) {
                    continue;
                }
                if (isset($activadosServicio[$doc->id()->value()])) {
                    continue;
                }
                $nombreNorm = $this->duplicadosService->normalizarNombre($doc->nombre());
                if (isset($nombresActivos[$nombreNorm])) {
                    continue;
                }
                $clave = $this->duplicadosService->claveSemantica($doc->nombre());
                if (null !== $clave && isset($clavesActivas[$clave])) {
                    continue;
                }

                $nombresServicioCarta[$nombreNorm] = true;
                if (null !== $clave) {
                    $clavesServicioCarta[$clave] = true;
                }

                $carta[] = [
                    'servicioDocumentoRequeridoId' => $doc->id()->value(),
                    'tramiteDocumentoRequeridoId' => null,
                    'origen' => OrigenDocumentoRequeridoExpediente::Servicio->value,
                    'origenLabel' => OrigenDocumentoRequeridoExpediente::Servicio->label(),
                    'nombre' => $doc->nombre(),
                    'descripcion' => $doc->descripcion(),
                    'tipo' => $doc->tipo()->value,
                    'maxImagenes' => $doc->maxImagenes(),
                    'orden' => $doc->orden(),
                ];
            }
        }

        $tramiteId = $expediente->tramiteId();
        if (null !== $tramiteId && '' !== $tramiteId) {
            foreach ($this->tramiteDocumentoRepository->findByTramiteId(new TramiteId($tramiteId)) as $doc) {
                if (FaseDocumentoTramite::DocumentosCliente !== $doc->fase()) {
                    continue;
                }
                if ($doc->activoPorDefecto()) {
                    continue;
                }
                if (isset($activadosTramite[$doc->id()->value()])) {
                    continue;
                }
                if ($this->duplicadosService->tramiteDuplicaServicio(
                    $doc->nombre(),
                    $nombresServicioCarta + $nombresActivos,
                    $clavesServicioCarta + $clavesActivas,
                )) {
                    continue;
                }
                $nombreNorm = $this->duplicadosService->normalizarNombre($doc->nombre());
                if (isset($nombresActivos[$nombreNorm])) {
                    continue;
                }
                $clave = $this->duplicadosService->claveSemantica($doc->nombre());
                if (null !== $clave && isset($clavesActivas[$clave])) {
                    continue;
                }

                $carta[] = [
                    'servicioDocumentoRequeridoId' => null,
                    'tramiteDocumentoRequeridoId' => $doc->id()->value(),
                    'origen' => OrigenDocumentoRequeridoExpediente::Tramite->value,
                    'origenLabel' => OrigenDocumentoRequeridoExpediente::Tramite->label(),
                    'nombre' => $doc->nombre(),
                    'descripcion' => $doc->descripcion(),
                    'tipo' => $doc->tipo()->value,
                    'maxImagenes' => $doc->maxImagenes(),
                    'orden' => $doc->orden(),
                ];
            }
        }

        usort($carta, static fn (array $a, array $b): int => ($a['orden'] <=> $b['orden']) ?: strcmp($a['nombre'], $b['nombre']));

        return $carta;
    }
}

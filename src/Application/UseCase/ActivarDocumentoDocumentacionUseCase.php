<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Application\Service\RequerimientosDuplicadosService;
use App\Domain\Entity\ExpedienteDocumentoRequerido;
use App\Domain\Entity\FaseDocumentoTramite;
use App\Domain\Entity\FaseNegocioExpediente;
use App\Domain\Entity\OrigenDocumentoRequeridoExpediente;
use App\Domain\Entity\ServicioDocumentoRequerido;
use App\Domain\Entity\TramiteDocumentoRequerido;
use App\Domain\Repository\ExpedienteDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\ExpedienteRepositoryInterface;
use App\Domain\Repository\ServicioDocumentoRequeridoRepositoryInterface;
use App\Domain\Repository\TramiteDocumentoRequeridoRepositoryInterface;
use App\Domain\ValueObject\ExpedienteDocumentoRequeridoId;
use App\Domain\ValueObject\ExpedienteId;
use App\Domain\ValueObject\ServicioDocumentoRequeridoId;
use App\Domain\ValueObject\ServicioId;
use App\Domain\ValueObject\TramiteDocumentoRequeridoId;
use App\Domain\ValueObject\TramiteId;

final class ActivarDocumentoDocumentacionUseCase
{
    public function __construct(
        private ExpedienteRepositoryInterface $expedienteRepository,
        private ExpedienteDocumentoRequeridoRepositoryInterface $expedienteDocumentoRepository,
        private ServicioDocumentoRequeridoRepositoryInterface $servicioDocumentoRepository,
        private TramiteDocumentoRequeridoRepositoryInterface $tramiteDocumentoRepository,
        private RequerimientosDuplicadosService $duplicadosService,
    ) {
    }

    /**
     * Activa un documento de la carta (plantilla) en el checklist del expediente.
     * Idempotente si ya existe por FK o nombre.
     */
    public function __invoke(
        string $expedienteId,
        ?string $servicioDocumentoRequeridoId = null,
        ?string $tramiteDocumentoRequeridoId = null,
    ): string {
        $id = new ExpedienteId($expedienteId);
        $expediente = $this->expedienteRepository->findById($id);
        if (null === $expediente) {
            throw new \InvalidArgumentException('Expediente no encontrado.');
        }

        if (FaseNegocioExpediente::Documentacion !== $expediente->faseNegocio()) {
            throw new \InvalidArgumentException('El expediente no está en fase de documentación.');
        }

        $servicioPlantillaId = null !== $servicioDocumentoRequeridoId && '' !== trim($servicioDocumentoRequeridoId)
            ? new ServicioDocumentoRequeridoId(trim($servicioDocumentoRequeridoId))
            : null;
        $tramitePlantillaId = null !== $tramiteDocumentoRequeridoId && '' !== trim($tramiteDocumentoRequeridoId)
            ? new TramiteDocumentoRequeridoId(trim($tramiteDocumentoRequeridoId))
            : null;

        if (null === $servicioPlantillaId && null === $tramitePlantillaId) {
            throw new \InvalidArgumentException('Debe indicar un documento de servicio o de trámite de la carta.');
        }

        if (null !== $servicioPlantillaId && null !== $tramitePlantillaId) {
            throw new \InvalidArgumentException('Indique solo un documento de la carta (servicio o trámite).');
        }

        $existentes = $this->expedienteDocumentoRepository->findByExpediente($id);
        foreach ($existentes as $existente) {
            if (null !== $servicioPlantillaId) {
                $ref = $existente->servicioDocumentoRequeridoId();
                if (null !== $ref && $ref->value() === $servicioPlantillaId->value()) {
                    return $existente->id()->value();
                }
            }
            if (null !== $tramitePlantillaId) {
                $ref = $existente->tramiteDocumentoRequeridoId();
                if (null !== $ref && $ref->value() === $tramitePlantillaId->value()) {
                    return $existente->id()->value();
                }
            }
        }

        if (null !== $servicioPlantillaId) {
            $plantilla = $this->findServicioPlantilla($expediente->servicioId(), $servicioPlantillaId);
            $nombreNorm = $this->duplicadosService->normalizarNombre($plantilla->nombre());
            foreach ($existentes as $existente) {
                if ($this->duplicadosService->normalizarNombre($existente->nombre()) === $nombreNorm) {
                    return $existente->id()->value();
                }
            }

            return $this->crearDesdeServicio($id, $plantilla, $existentes);
        }

        /** @var TramiteDocumentoRequeridoId $tramitePlantillaId */
        $plantilla = $this->findTramitePlantilla($expediente->tramiteId(), $tramitePlantillaId);
        $nombreNorm = $this->duplicadosService->normalizarNombre($plantilla->nombre());
        foreach ($existentes as $existente) {
            if ($this->duplicadosService->normalizarNombre($existente->nombre()) === $nombreNorm) {
                return $existente->id()->value();
            }
        }

        return $this->crearDesdeTramite($id, $plantilla, $existentes);
    }

    /**
     * @param list<ExpedienteDocumentoRequerido> $existentes
     */
    private function crearDesdeServicio(
        ExpedienteId $expedienteId,
        ServicioDocumentoRequerido $plantilla,
        array $existentes,
    ): string {
        $docId = new ExpedienteDocumentoRequeridoId(bin2hex(random_bytes(16)));
        $this->expedienteDocumentoRepository->save(new ExpedienteDocumentoRequerido(
            $docId,
            $expedienteId,
            $plantilla->nombre(),
            $plantilla->descripcion(),
            true,
            $plantilla->tipo(),
            $plantilla->maxImagenes(),
            $this->nextOrden($existentes),
            OrigenDocumentoRequeridoExpediente::Servicio,
            null,
            $plantilla->id(),
        ));

        return $docId->value();
    }

    /**
     * @param list<ExpedienteDocumentoRequerido> $existentes
     */
    private function crearDesdeTramite(
        ExpedienteId $expedienteId,
        TramiteDocumentoRequerido $plantilla,
        array $existentes,
    ): string {
        $docId = new ExpedienteDocumentoRequeridoId(bin2hex(random_bytes(16)));
        $this->expedienteDocumentoRepository->save(new ExpedienteDocumentoRequerido(
            $docId,
            $expedienteId,
            $plantilla->nombre(),
            $plantilla->descripcion(),
            true,
            $plantilla->tipo(),
            $plantilla->maxImagenes(),
            max(100, $this->nextOrden($existentes)),
            OrigenDocumentoRequeridoExpediente::Tramite,
            $plantilla->id(),
        ));

        return $docId->value();
    }

    private function findServicioPlantilla(?string $servicioId, ServicioDocumentoRequeridoId $plantillaId): ServicioDocumentoRequerido
    {
        if (null === $servicioId || '' === $servicioId) {
            throw new \InvalidArgumentException('El expediente no tiene servicio asociado.');
        }

        foreach ($this->servicioDocumentoRepository->findByServicioId(new ServicioId($servicioId)) as $doc) {
            if ($doc->id()->value() !== $plantillaId->value()) {
                continue;
            }
            if (FaseDocumentoTramite::DocumentosCliente !== $doc->fase()) {
                throw new \InvalidArgumentException('El documento de plantilla no pertenece a la fase de documentación.');
            }

            return $doc;
        }

        throw new \InvalidArgumentException('Documento de servicio no encontrado en la carta.');
    }

    private function findTramitePlantilla(?string $tramiteId, TramiteDocumentoRequeridoId $plantillaId): TramiteDocumentoRequerido
    {
        if (null === $tramiteId || '' === $tramiteId) {
            throw new \InvalidArgumentException('El expediente no tiene trámite asociado.');
        }

        foreach ($this->tramiteDocumentoRepository->findByTramiteId(new TramiteId($tramiteId)) as $doc) {
            if ($doc->id()->value() !== $plantillaId->value()) {
                continue;
            }
            if (FaseDocumentoTramite::DocumentosCliente !== $doc->fase()) {
                throw new \InvalidArgumentException('El documento de plantilla no pertenece a la fase de documentación.');
            }

            return $doc;
        }

        throw new \InvalidArgumentException('Documento de trámite no encontrado en la carta.');
    }

    /**
     * @param list<ExpedienteDocumentoRequerido> $existentes
     */
    private function nextOrden(array $existentes): int
    {
        $maxOrden = -1;
        foreach ($existentes as $doc) {
            $maxOrden = max($maxOrden, $doc->orden());
        }

        return $maxOrden + 1;
    }
}

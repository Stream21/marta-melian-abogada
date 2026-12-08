<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Repository\ClienteRepositoryInterface;
use App\Domain\Repository\ExpedienteRepositoryInterface;
use App\Domain\ValueObject\ClienteId;

/**
 * Export DSAR (art. 15) — metadatos y PII del cliente + listado de expedientes.
 * No incluye binarios; el despacho adjuntará docs bajo secreto profesional.
 */
final class ExportarDatosClienteDsarUseCase
{
    public function __construct(
        private ClienteRepositoryInterface $clienteRepository,
        private ExpedienteRepositoryInterface $expedienteRepository,
    ) {
    }

    /**
     * @return array{cliente: array<string, mixed>, expedientes: list<array<string, mixed>>, exportedAt: string}
     */
    public function __invoke(string $clienteId): array
    {
        $cliente = $this->clienteRepository->findById(new ClienteId($clienteId));
        if (null === $cliente) {
            throw new \InvalidArgumentException('Cliente no encontrado.');
        }

        $expedientes = [];
        foreach ($this->expedienteRepository->findAll() as $exp) {
            if ($exp->clienteId() !== $clienteId) {
                continue;
            }
            $expedientes[] = [
                'id' => $exp->id()->value(),
                'numero' => $exp->numero(),
                'titulo' => $exp->titulo(),
                'estado' => $exp->estado()->value,
                'faseNegocio' => $exp->faseNegocio()->value,
                'fechaApertura' => $exp->fechaApertura()->format(\DateTimeInterface::ATOM),
            ];
        }

        return [
            'cliente' => [
                'id' => $cliente->id()->value(),
                'nombre' => $cliente->nombre(),
                'nacionalidad' => $cliente->nacionalidad(),
                'tipoDocumento' => $cliente->tipoDocumento(),
                'numDocumento' => $cliente->numDocumento(),
                'fechaNacimiento' => $cliente->fechaNacimiento()?->format('Y-m-d'),
                'lugarNacimiento' => $cliente->lugarNacimiento(),
                'estadoCivil' => $cliente->estadoCivil(),
                'domicilio' => $cliente->domicilio(),
                'codigoPostal' => $cliente->codigoPostal(),
                'ciudad' => $cliente->ciudad(),
                'provincia' => $cliente->provincia(),
                'telefono' => $cliente->telefono(),
                'email' => $cliente->email(),
            ],
            'expedientes' => $expedientes,
            'exportedAt' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'nota' => 'Exportación de datos personales. Documentos binarios sujetos a secreto profesional; entregar bajo criterio del despacho.',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Entity\Cliente;
use App\Domain\Repository\ClienteRepositoryInterface;
use App\Domain\Repository\ExpedienteRepositoryInterface;
use App\Domain\ValueObject\ClienteId;

/**
 * Derecho al olvido operativo: anonimiza PII si no hay retención legal ni expedientes abiertos.
 */
final class AnonimizarClienteUseCase
{
    public function __construct(
        private ClienteRepositoryInterface $clienteRepository,
        private ExpedienteRepositoryInterface $expedienteRepository,
    ) {
    }

    public function __invoke(string $clienteId): void
    {
        $id = new ClienteId($clienteId);
        $cliente = $this->clienteRepository->findById($id);
        if (null === $cliente) {
            throw new \InvalidArgumentException('Cliente no encontrado.');
        }

        if ($this->clienteRepository->hasRetencionLegal($id)) {
            throw new \InvalidArgumentException('Cliente con retención legal; no se puede anonimizar.');
        }

        foreach ($this->expedienteRepository->findAll() as $exp) {
            if ($exp->clienteId() === $clienteId && $exp->estado()->isOperativo()) {
                throw new \InvalidArgumentException('Hay expedientes abiertos; archive/cancele antes de anonimizar.');
            }
        }

        $anon = new Cliente(
            $cliente->id(),
            'ANONIMIZADO',
            '',
            '',
            '',
            null,
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            'ES',
            $cliente->createdAt(),
            new \DateTimeImmutable(),
            null,
            $cliente->holdedEstado(),
            null,
            'Anonimizado por DSAR',
            null,
            null,
            null,
            null,
        );

        $this->clienteRepository->save($anon);
    }
}

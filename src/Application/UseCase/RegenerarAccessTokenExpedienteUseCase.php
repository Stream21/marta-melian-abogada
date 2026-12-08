<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Repository\ExpedienteRepositoryInterface;
use App\Domain\ValueObject\ExpedienteId;

/**
 * Revocación manual del enlace portal (fuga / cierre). Reenvío a cargo del despacho.
 */
final class RegenerarAccessTokenExpedienteUseCase
{
    public function __construct(
        private ExpedienteRepositoryInterface $expedienteRepository,
        private string $frontendBaseUrl,
    ) {
    }

    /**
     * @return array{accessToken: string, accessUrl: string}
     */
    public function __invoke(string $expedienteId): array
    {
        $expediente = $this->expedienteRepository->findById(new ExpedienteId($expedienteId));
        if (null === $expediente) {
            throw new \InvalidArgumentException('Expediente no encontrado.');
        }

        $token = bin2hex(random_bytes(32));
        $updated = $expediente->withAccessToken($token);
        $this->expedienteRepository->save($updated);

        return [
            'accessToken' => $token,
            'accessUrl' => rtrim($this->frontendBaseUrl, '/') . '/acceso/' . $token,
        ];
    }
}

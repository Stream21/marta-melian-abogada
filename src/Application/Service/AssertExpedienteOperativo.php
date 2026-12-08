<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity\Expediente;

final class AssertExpedienteOperativo
{
    public function __invoke(Expediente $expediente): void
    {
        if (!$expediente->estado()->isOperativo()) {
            throw new \InvalidArgumentException(
                'El expediente no está operativo (cancelado o archivado). Reábralo para modificar.',
            );
        }
    }
}

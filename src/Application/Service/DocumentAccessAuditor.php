<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Repository\DocumentAccessLogRepositoryInterface;
use App\Domain\Entity\DocumentAccessLog;
use App\Domain\ValueObject\DocumentAccessLogId;
use Ramsey\Uuid\Uuid;

final class DocumentAccessAuditor
{
    public function __construct(
        private DocumentAccessLogRepositoryInterface $repository,
    ) {
    }

    public function log(
        string $actorType,
        ?string $userId,
        ?string $expedienteId,
        string $resourceType,
        string $resourceRef,
        ?string $ip,
    ): void {
        $this->repository->save(new DocumentAccessLog(
            new DocumentAccessLogId(Uuid::uuid4()->toString()),
            $actorType,
            $userId,
            $expedienteId,
            $resourceType,
            $resourceRef,
            $ip,
            new \DateTimeImmutable(),
        ));
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\DocumentAccessLog;
use App\Domain\Repository\DocumentAccessLogRepositoryInterface;
use App\Infrastructure\Persistence\Doctrine\Entity\DocumentAccessLogOrm;
use Doctrine\ORM\EntityManagerInterface;

final class DocumentAccessLogRepository implements DocumentAccessLogRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function save(DocumentAccessLog $log): void
    {
        $orm = new DocumentAccessLogOrm();
        $orm->setId($log->id()->value());
        $orm->setActorType($log->actorType());
        $orm->setUserId($log->userId());
        $orm->setExpedienteId($log->expedienteId());
        $orm->setResourceType($log->resourceType());
        $orm->setResourceRef($log->resourceRef());
        $orm->setIp($log->ip());
        $orm->setCreatedAt($log->createdAt());

        $this->entityManager->persist($orm);
        $this->entityManager->flush();
    }
}

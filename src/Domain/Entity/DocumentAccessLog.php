<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\DocumentAccessLogId;

final readonly class DocumentAccessLog
{
    public function __construct(
        private DocumentAccessLogId $id,
        private string $actorType,
        private ?string $userId,
        private ?string $expedienteId,
        private string $resourceType,
        private string $resourceRef,
        private ?string $ip,
        private \DateTimeImmutable $createdAt,
    ) {
    }

    public function id(): DocumentAccessLogId
    {
        return $this->id;
    }

    public function actorType(): string
    {
        return $this->actorType;
    }

    public function userId(): ?string
    {
        return $this->userId;
    }

    public function expedienteId(): ?string
    {
        return $this->expedienteId;
    }

    public function resourceType(): string
    {
        return $this->resourceType;
    }

    public function resourceRef(): string
    {
        return $this->resourceRef;
    }

    public function ip(): ?string
    {
        return $this->ip;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}

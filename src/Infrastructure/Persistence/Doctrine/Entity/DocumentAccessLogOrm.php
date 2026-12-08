<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'document_access_log')]
#[ORM\Index(name: 'IDX_DOC_ACCESS_EXP', columns: ['expediente_id'])]
#[ORM\Index(name: 'IDX_DOC_ACCESS_CREATED', columns: ['created_at'])]
class DocumentAccessLogOrm
{
    #[ORM\Id]
    #[ORM\Column(type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\Column(type: Types::STRING, length: 20)]
    private string $actorType;

    #[ORM\Column(type: Types::STRING, length: 36, nullable: true)]
    private ?string $userId = null;

    #[ORM\Column(type: Types::STRING, length: 36, nullable: true)]
    private ?string $expedienteId = null;

    #[ORM\Column(type: Types::STRING, length: 64)]
    private string $resourceType;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $resourceRef;

    #[ORM\Column(type: Types::STRING, length: 45, nullable: true)]
    private ?string $ip = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function getId(): string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getActorType(): string
    {
        return $this->actorType;
    }

    public function setActorType(string $actorType): void
    {
        $this->actorType = $actorType;
    }

    public function getUserId(): ?string
    {
        return $this->userId;
    }

    public function setUserId(?string $userId): void
    {
        $this->userId = $userId;
    }

    public function getExpedienteId(): ?string
    {
        return $this->expedienteId;
    }

    public function setExpedienteId(?string $expedienteId): void
    {
        $this->expedienteId = $expedienteId;
    }

    public function getResourceType(): string
    {
        return $this->resourceType;
    }

    public function setResourceType(string $resourceType): void
    {
        $this->resourceType = $resourceType;
    }

    public function getResourceRef(): string
    {
        return $this->resourceRef;
    }

    public function setResourceRef(string $resourceRef): void
    {
        $this->resourceRef = $resourceRef;
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function setIp(?string $ip): void
    {
        $this->ip = $ip;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

final readonly class DocumentAccessLogId
{
    public function __construct(private string $value)
    {
        if ('' === trim($value)) {
            throw new \InvalidArgumentException('DocumentAccessLogId vacío.');
        }
    }

    public function value(): string
    {
        return $this->value;
    }
}

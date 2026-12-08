<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\DocumentAccessLog;

interface DocumentAccessLogRepositoryInterface
{
    public function save(DocumentAccessLog $log): void;
}

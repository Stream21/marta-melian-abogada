<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\EstadoFaseExpediente;
use App\Domain\Entity\EstadoExpediente;
use App\Domain\Entity\Expediente;
use App\Domain\Entity\FaseNegocioExpediente;
use App\Domain\Entity\MetodoPagoExpediente;
use App\Domain\Entity\PlanPagoExpediente;
use App\Domain\Entity\SubfaseTramitacion;
use App\Application\Service\TokenLookupHasher;
use App\Domain\Repository\ExpedienteRepositoryInterface;
use App\Domain\ValueObject\ClienteId;
use App\Domain\ValueObject\ExpedienteId;
use App\Infrastructure\Persistence\Doctrine\Entity\ExpedienteOrm;
use Doctrine\ORM\EntityManagerInterface;

final class ExpedienteRepository implements ExpedienteRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TokenLookupHasher $tokenLookupHasher,
    ) {
    }

    public function save(Expediente $expediente): void
    {
        $existing = $this->entityManager->getRepository(ExpedienteOrm::class)->find($expediente->id()->value());

        if ($existing instanceof ExpedienteOrm) {
            $this->applyDomainToOrm($existing, $expediente);
        } else {
            $this->entityManager->persist($this->domainToOrm($expediente));
        }

        $this->entityManager->flush();
    }

    public function findById(ExpedienteId $id): ?Expediente
    {
        $orm = $this->entityManager->getRepository(ExpedienteOrm::class)->find($id->value());

        return $orm instanceof ExpedienteOrm ? $this->ormToDomain($orm) : null;
    }

    public function findByAccessToken(string $token): ?Expediente
    {
        $repo = $this->entityManager->getRepository(ExpedienteOrm::class);
        $hash = $this->tokenLookupHasher->hash($token);
        $orm = $repo->findOneBy(['accessTokenHash' => $hash]);

        if (!$orm instanceof ExpedienteOrm) {
            // Legacy rows: clear token still stored; backfill hash on hit.
            $orm = $repo->findOneBy(['accessToken' => $token]);
            if ($orm instanceof ExpedienteOrm && null === $orm->getAccessTokenHash()) {
                $orm->setAccessTokenHash($hash);
                $this->entityManager->flush();
            }
        }

        return $orm instanceof ExpedienteOrm ? $this->ormToDomain($orm) : null;
    }

    public function nextNumeroForYear(int $year): string
    {
        $prefix = 'EXP-' . $year . '/';
        $conn = $this->entityManager->getConnection();
        $result = $conn->fetchOne(
            'SELECT numero FROM expediente WHERE numero LIKE :prefix ORDER BY numero DESC LIMIT 1',
            ['prefix' => $prefix . '%'],
        );

        $secuencia = 1;
        if (is_string($result) && preg_match('/EXP-\d{4}\/(\d+)$/', $result, $matches)) {
            $secuencia = (int) $matches[1] + 1;
        }

        return $prefix . str_pad((string) $secuencia, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return Expediente[]
     */
    public function findAll(): array
    {
        $orms = $this->entityManager->getRepository(ExpedienteOrm::class)->findBy([], ['fechaApertura' => 'DESC']);

        return array_map($this->ormToDomain(...), $orms);
    }

    public function findByClienteId(ClienteId $clienteId): array
    {
        $orms = $this->entityManager->getRepository(ExpedienteOrm::class)->findBy(
            ['clienteId' => $clienteId->value()],
            ['fechaApertura' => 'DESC'],
        );

        return array_map($this->ormToDomain(...), $orms);
    }

    /**
     * @return Expediente[]
     */
    public function search(string $query, int $limit = 20): array
    {
        $trimmed = trim($query);
        if ('' === $trimmed) {
            return [];
        }

        $like = '%' . addcslashes(mb_strtolower($trimmed), '%_\\') . '%';

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('e')
            ->from(ExpedienteOrm::class, 'e')
            ->where($qb->expr()->orX(
                'LOWER(e.numero) LIKE :like',
                'LOWER(e.titulo) LIKE :like',
                'LOWER(e.clientName) LIKE :like',
                'LOWER(e.caseReference) LIKE :like',
            ))
            ->setParameter('like', $like)
            ->orderBy('e.fechaApertura', 'DESC')
            ->setMaxResults($limit);

        /** @var ExpedienteOrm[] $orms */
        $orms = $qb->getQuery()->getResult();

        return array_map($this->ormToDomain(...), $orms);
    }

    public function remove(Expediente $expediente): void
    {
        $orm = $this->entityManager->getRepository(ExpedienteOrm::class)->find($expediente->id()->value());
        if ($orm instanceof ExpedienteOrm) {
            $this->entityManager->remove($orm);
            $this->entityManager->flush();
        }
    }

    private function ormToDomain(ExpedienteOrm $orm): Expediente
    {
        return new Expediente(
            new ExpedienteId($orm->getId()),
            $orm->getNumero(),
            $orm->getTitulo(),
            EstadoExpediente::fromStorage($orm->getEstado()),
            $orm->getFechaApertura(),
            $orm->getClientName(),
            $orm->getCaseReference(),
            $orm->getFolderPath(),
            $orm->getPaymentStatus(),
            $orm->getClienteId(),
            $orm->getTramiteId(),
            $orm->getServicioId(),
            FaseNegocioExpediente::from($orm->getFaseNegocio()),
            EstadoFaseExpediente::from($orm->getEstadoFase()),
            (float) $orm->getHonorariosAcordados(),
            MetodoPagoExpediente::from($orm->getMetodoPago()),
            PlanPagoExpediente::from($orm->getPlanPago()),
            $orm->getNumCuotas(),
            $orm->getAccessToken(),
            $orm->getFechaVencimientoFase(),
            $orm->getFechaUltimoCambioEstado(),
            $orm->getFechaFirmaContrato(),
            $this->normalizarCalendarioPagos($orm->getCalendarioPagos()),
            SubfaseTramitacion::fromString($orm->getSubfaseTramitacion()),
            $orm->getHoldedInvoiceId(),
            Expediente::normalizarCanales($orm->getCanalesNotificacion() ?? []),
        );
    }

    /**
     * @param array<int, array<string, mixed>>|null $raw
     *
     * @return list<array{numero: int, importe: float, fechaVencimiento: string, estado: string}>|null
     */
    private function normalizarCalendarioPagos(?array $raw): ?array
    {
        if (null === $raw || [] === $raw) {
            return null;
        }

        $resultado = [];
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $resultado[] = [
                'numero' => (int) ($item['numero'] ?? 0),
                'importe' => (float) ($item['importe'] ?? 0),
                'fechaVencimiento' => (string) ($item['fechaVencimiento'] ?? ''),
                'estado' => (string) ($item['estado'] ?? 'pendiente'),
            ];
        }

        return [] === $resultado ? null : $resultado;
    }

    private function domainToOrm(Expediente $expediente): ExpedienteOrm
    {
        $orm = new ExpedienteOrm();
        $orm->setId($expediente->id()->value());
        $this->applyDomainToOrm($orm, $expediente);

        return $orm;
    }

    private function applyDomainToOrm(ExpedienteOrm $orm, Expediente $expediente): void
    {
        $orm->setNumero($expediente->numero());
        $orm->setTitulo($expediente->titulo());
        $orm->setEstado($expediente->estado()->value);
        $orm->setFechaApertura($expediente->fechaApertura());
        $orm->setClientName($expediente->clientName());
        $orm->setCaseReference($expediente->caseReference());
        $orm->setFolderPath($expediente->folderPath());
        $orm->setPaymentStatus($expediente->paymentStatus());
        $orm->setClienteId($expediente->clienteId());
        $orm->setTramiteId($expediente->tramiteId());
        $orm->setServicioId($expediente->servicioId());
        $orm->setFaseNegocio($expediente->faseNegocio()->value);
        $orm->setEstadoFase($expediente->estadoFase()->value);
        $orm->setSubfaseTramitacion($expediente->subfaseTramitacion()?->value);
        $orm->setHonorariosAcordados(number_format($expediente->honorariosAcordados(), 2, '.', ''));
        $orm->setMetodoPago($expediente->metodoPago()->value);
        $orm->setPlanPago($expediente->planPago()->value);
        $orm->setNumCuotas($expediente->numCuotas());
        $orm->setAccessToken($expediente->accessToken());
        $token = $expediente->accessToken();
        $orm->setAccessTokenHash(
            null !== $token && '' !== $token ? $this->tokenLookupHasher->hash($token) : null,
        );
        $orm->setFechaVencimientoFase($expediente->fechaVencimientoFase());
        $orm->setFechaUltimoCambioEstado($expediente->fechaUltimoCambioEstado());
        $orm->setFechaFirmaContrato($expediente->fechaFirmaContrato());
        $orm->setCalendarioPagos($expediente->calendarioPagos());
        $orm->setHoldedInvoiceId($expediente->holdedInvoiceId());
        $orm->setCanalesNotificacion(
            [] === $expediente->canalesNotificacion() ? null : $expediente->canalesNotificacion(),
        );
    }
}

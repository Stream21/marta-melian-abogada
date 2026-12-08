<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Voter;

use App\Domain\Entity\Expediente;
use App\Infrastructure\Persistence\Doctrine\Entity\DoctrineUser;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Single-tenant: cualquier staff autenticado puede ver/descargar expedientes.
 * ROLE_ADMIN no cambia el acceso a expedientes; se usa en config sensible.
 *
 * @extends Voter<string, Expediente|string>
 */
final class ExpedienteVoter extends Voter
{
    public const VIEW = 'EXPEDIENTE_VIEW';
    public const DOWNLOAD = 'EXPEDIENTE_DOWNLOAD';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::DOWNLOAD], true)
            && (null === $subject || $subject instanceof Expediente || \is_string($subject));
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof DoctrineUser) {
            return false;
        }

        $roles = $user->getRoles();

        return \in_array('ROLE_USER', $roles, true) || \in_array('ROLE_ADMIN', $roles, true);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Security;

use App\Infrastructure\Persistence\Doctrine\Entity\DoctrineUser;
use App\Infrastructure\Security\Voter\ExpedienteVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

final class ExpedienteVoterTest extends TestCase
{
    public function testStaffCanDownload(): void
    {
        $user = new DoctrineUser();
        $user->setId('00000000-0000-0000-0000-000000000001');
        $user->setEmail('a@b.c');
        $user->setPassword('x');
        $user->setRoles(['ROLE_USER']);

        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());
        $voter = new ExpedienteVoter();
        $vote = $voter->vote($token, 'any', [ExpedienteVoter::DOWNLOAD]);

        self::assertSame(1, $vote);
    }
}

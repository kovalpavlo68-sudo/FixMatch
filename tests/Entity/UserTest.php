<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testEmailIsNormalizedAndUserRoleIsAlwaysPresent(): void
    {
        $user = (new User())
            ->setEmail('KLIENT@EXAMPLE.PL')
            ->setRoles(['ROLE_CONTRACTOR']);

        self::assertSame('klient@example.pl', $user->getUserIdentifier());
        self::assertSame(['ROLE_CONTRACTOR', 'ROLE_USER'], $user->getRoles());
    }

    public function testFullNameUsesTheProvidedFirstAndLastName(): void
    {
        $user = (new User())
            ->setFirstName('Anna')
            ->setLastName('Nowak');

        self::assertSame('Anna Nowak', $user->getFullName());
    }
}

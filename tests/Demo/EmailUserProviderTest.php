<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Demo;

use App\Entity\User;
use App\Security\EmailUserProvider;

final class EmailUserProviderTest extends DemoTestCase
{
    public function testItLoadsTheUserThroughTheEmailBlindIndex(): void
    {
        $user = $this->createUser('provider');
        $this->entityManager->flush();

        $id = $user->getId();
        $email = (string) $user->getEmail();

        $provider = self::getContainer()->get(EmailUserProvider::class);
        $loaded = $provider->loadUserByIdentifier($email);

        self::assertInstanceOf(User::class, $loaded);
        self::assertSame($id, $loaded->getId());
        self::assertSame($email, $loaded->getEmail());
    }

    public function testItRefreshesAUserFromTheSession(): void
    {
        $user = $this->createUser('refresh');
        $this->entityManager->flush();

        $id = $user->getId();
        $email = (string) $user->getEmail();

        $serialized = unserialize(serialize($user));
        self::assertInstanceOf(User::class, $serialized);
        self::assertSame($email, $serialized->getEmail());

        $provider = self::getContainer()->get(EmailUserProvider::class);
        $refreshed = $provider->refreshUser($serialized);

        self::assertSame($id, $refreshed->getId());
        self::assertSame($email, $refreshed->getEmail());
    }
}

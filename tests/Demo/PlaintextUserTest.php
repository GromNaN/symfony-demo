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

final class PlaintextUserTest extends DemoTestCase
{
    public function testTheEmailIsStoredInPlaintext(): void
    {
        $user = $this->createUser('plaintext');
        $this->entityManager->flush();

        $stored = $this->entityManager->getConnection()->fetchOne(
            'SELECT email FROM symfony_demo_user WHERE id = ?',
            [$user->getId()],
        );

        self::assertSame($user->getEmail(), $stored);
        self::assertSame($user->getUsername(), $user->getUserIdentifier());
    }
}

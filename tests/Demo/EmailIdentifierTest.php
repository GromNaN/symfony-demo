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

final class EmailIdentifierTest extends DemoTestCase
{
    public function testTheEmailIsTheIdentifierButTheColumnIsCiphertext(): void
    {
        $user = $this->createUser('identifier');
        $this->entityManager->flush();

        $id = $user->getId();
        $email = (string) $user->getEmail();

        $stored = $this->entityManager->getConnection()->fetchOne(
            'SELECT encode(email, \'hex\') FROM symfony_demo_user WHERE id = ?',
            [$id],
        );

        self::assertNotSame(bin2hex($email), $stored);

        $this->entityManager->clear();
        $reloaded = $this->entityManager->find(User::class, $id);

        self::assertInstanceOf(User::class, $reloaded);
        self::assertSame($email, $reloaded->getUserIdentifier());
    }
}

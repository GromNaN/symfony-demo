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

final class UserEncryptionTest extends DemoTestCase
{
    public function testTheEmailAndFullNameAreEncryptedAtRest(): void
    {
        $user = $this->createUser('encrypted');
        $this->entityManager->flush();

        $id = $user->getId();
        $email = (string) $user->getEmail();

        $row = $this->entityManager->getConnection()->fetchAssociative(
            'SELECT encode(email, \'hex\') AS email_hex, encode(full_name, \'hex\') AS name_hex FROM symfony_demo_user WHERE id = ?',
            [$id],
        );

        self::assertIsArray($row);
        self::assertNotSame(bin2hex($email), $row['email_hex']);
        self::assertNotSame(bin2hex('Demo encrypted'), $row['name_hex']);

        $this->entityManager->clear();
        $reloaded = $this->entityManager->find(User::class, $id);

        self::assertInstanceOf(User::class, $reloaded);
        self::assertSame($email, $reloaded->getEmail());
        self::assertSame('Demo encrypted', $reloaded->getFullName());
    }
}

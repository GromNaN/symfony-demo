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
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class DemoTestCase extends KernelTestCase
{
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
    }

    protected function createUser(string $prefix, ?string $email = null): User
    {
        $suffix = bin2hex(random_bytes(4));
        $username = $prefix.'_'.$suffix;

        $user = new User();
        $user->setFullName('Demo '.$prefix);
        $user->setUsername($username);
        $user->setEmail($email ?? $username.'@example.com');
        $user->setPassword('not-a-real-hash');

        $this->entityManager->persist($user);

        return $user;
    }

    protected static function unique(string $prefix): string
    {
        return $prefix.'_'.bin2hex(random_bytes(4));
    }
}

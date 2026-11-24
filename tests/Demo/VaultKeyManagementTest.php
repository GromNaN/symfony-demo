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

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\KeyManagement\EncrypterInterface;

final class VaultKeyManagementTest extends KernelTestCase
{
    public function testTheVaultClientIsRegistered(): void
    {
        self::bootKernel();

        $client = self::getContainer()->get('key_management.vault');

        self::assertInstanceOf(EncrypterInterface::class, $client);
    }
}

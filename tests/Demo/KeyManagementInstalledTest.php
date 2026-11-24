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

final class KeyManagementInstalledTest extends KernelTestCase
{
    public function testTheBundleIsRegistered(): void
    {
        $kernel = self::bootKernel();

        self::assertArrayHasKey('KeyManagementBundle', $kernel->getBundles());
    }
}

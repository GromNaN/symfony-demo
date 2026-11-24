<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\KeyManagement\Projection;

use App\KeyManagement\Projection\Trigram;
use PHPUnit\Framework\TestCase;

final class TrigramTest extends TestCase
{
    public function testAValueShorterThanThreeCharactersCoversNothing(): void
    {
        self::assertSame([], new Trigram()->cover('ab'));
    }

    public function testItFoldsCaseAndWhitespace(): void
    {
        self::assertSame(['lor', 'ore', 'rem'], new Trigram()->cover('  LoRem  '));
    }

    public function testItKeepsEachFormOnce(): void
    {
        self::assertSame(['aaa'], new Trigram()->cover('aaaa'));
    }

    public function testItCoversSpacesBetweenWords(): void
    {
        self::assertSame(['a b', ' b ', 'b c'], new Trigram()->cover('a b c'));
    }
}

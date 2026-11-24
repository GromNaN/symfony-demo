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

use App\KeyManagement\TitleDecoy;

final class TitleDecoyTest extends DemoTestCase
{
    public function testTheSameBucketGivesTheSameTag(): void
    {
        $decoy = self::getContainer()->get(TitleDecoy::class);

        $first = $decoy->tagForId(3);
        $second = $decoy->tagForId(3 + TitleDecoy::BUCKETS);

        self::assertSame($first, $second);
        self::assertSame($decoy->tagForBucket(3), $first);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $first);
    }
}

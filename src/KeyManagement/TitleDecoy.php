<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\KeyManagement;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\KeyManagement\BlindIndexInterface;

/**
 * Derives a decoy tag from a bucket number.
 *
 * The bucket of a row is its id modulo BUCKETS. The tag looks like any other
 * trigram tag, so a reader of the column cannot tell it apart from a real one.
 */
final class TitleDecoy
{
    public const int BUCKETS = 8;

    public function __construct(
        #[Autowire(service: 'app.index.post_title')]
        private readonly BlindIndexInterface $titleIndex,
    ) {
    }

    public function tagForId(int $id): string
    {
        return $this->tagForBucket($id % self::BUCKETS);
    }

    public function tagForBucket(int $bucket): string
    {
        return $this->tagForValue(\sprintf('%03d', $bucket));
    }

    public function randomTag(): string
    {
        return $this->tagForBucket(random_int(0, self::BUCKETS - 1));
    }

    private function tagForValue(string $value): string
    {
        return $this->titleIndex->allOf($value)[0];
    }
}

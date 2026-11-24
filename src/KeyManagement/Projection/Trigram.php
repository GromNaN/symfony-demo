<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\KeyManagement\Projection;

use Symfony\Component\KeyManagement\BlindIndex\CoveringProjectionInterface;

/**
 * Covers every three-character window of a value.
 *
 * The index stores one tag per trigram, so a search intersects the tags of the
 * searched fragment. A value shorter than three characters covers nothing.
 */
final class Trigram implements CoveringProjectionInterface
{
    public function cover(#[\SensitiveParameter] string $value): array
    {
        $value = preg_replace('/\s+/u', ' ', trim(mb_strtolower($value))) ?? $value;
        $length = mb_strlen($value);

        if ($length < 3) {
            return [];
        }

        $forms = [];

        for ($offset = 0; $offset + 3 <= $length; ++$offset) {
            $forms[] = mb_substr($value, $offset, 3);
        }

        return array_values(array_unique($forms));
    }
}

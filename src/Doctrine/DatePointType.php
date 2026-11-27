<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Doctrine;

use Doctrine\ODM\MongoDB\Types\DateImmutableType;
use Symfony\Component\Clock\DatePoint;

/**
 * Maps the Symfony Clock DatePoint class to MongoDB date values.
 */
final class DatePointType extends DateImmutableType
{
    public static function getDateTime(mixed $value): \DateTimeInterface
    {
        $dateTime = parent::getDateTime($value);

        return $dateTime instanceof DatePoint ? $dateTime : DatePoint::createFromInterface($dateTime);
    }
}

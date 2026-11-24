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

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDbalType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Maps a PHP list of strings to a PostgreSQL TEXT[] column.
 *
 * The demo only stores 64 character hexadecimal tags, so the literal encoding
 * stays simple. It is not a general purpose PostgreSQL array type.
 */
#[AsDbalType]
final class TextArrayType extends Type
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'TEXT[]';
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        $items = array_map(
            static fn (string $item): string => '"'.addcslashes($item, '"\\').'"',
            $value,
        );

        return '{'.implode(',', $items).'}';
    }

    /**
     * @return list<string>
     */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): array
    {
        if (null === $value || [] === $value) {
            return [];
        }

        if (\is_array($value)) {
            return $value;
        }

        $value = trim((string) $value, '{}');

        return '' === $value ? [] : str_getcsv($value, ',', '"', '\\');
    }
}

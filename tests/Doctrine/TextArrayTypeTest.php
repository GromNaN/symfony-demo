<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Doctrine;

use App\Doctrine\TextArrayType;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use PHPUnit\Framework\TestCase;

final class TextArrayTypeTest extends TestCase
{
    public function testItRoundTripsAListOfTags(): void
    {
        $type = new TextArrayType();
        $platform = new PostgreSQLPlatform();

        $databaseValue = $type->convertToDatabaseValue(['tag1', 'tag2'], $platform);

        self::assertSame('{"tag1","tag2"}', $databaseValue);
        self::assertSame(['tag1', 'tag2'], $type->convertToPHPValue($databaseValue, $platform));
    }

    public function testItRoundTripsAnEmptyList(): void
    {
        $type = new TextArrayType();
        $platform = new PostgreSQLPlatform();

        self::assertSame('{}', $type->convertToDatabaseValue([], $platform));
        self::assertSame([], $type->convertToPHPValue('{}', $platform));
    }

    public function testItKeepsNull(): void
    {
        $type = new TextArrayType();
        $platform = new PostgreSQLPlatform();

        self::assertNull($type->convertToDatabaseValue(null, $platform));
        self::assertSame([], $type->convertToPHPValue(null, $platform));
    }
}

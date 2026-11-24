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

final class EmailBlindIndexTest extends DemoTestCase
{
    public function testEqualEmailsShareTheSameTag(): void
    {
        $email = self::unique('shared').'@example.com';

        $first = $this->createUser('tag_a', $email);
        $second = $this->createUser('tag_b', $email);
        $this->entityManager->flush();

        $rows = $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT email_index FROM symfony_demo_user WHERE id IN (?, ?)',
            [$first->getId(), $second->getId()],
        );

        self::assertCount(2, $rows);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $rows[0]['email_index']);
        self::assertSame($rows[0]['email_index'], $rows[1]['email_index']);

        $index = self::getContainer()->get('app.index.user_email');

        self::assertSame($index->of($email), $rows[0]['email_index']);
    }
}

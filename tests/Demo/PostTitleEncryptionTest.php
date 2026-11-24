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

use App\Entity\Post;

final class PostTitleEncryptionTest extends DemoTestCase
{
    public function testTheTitleIsEncryptedAtRest(): void
    {
        $post = $this->createPost();
        $this->entityManager->flush();

        $id = $post->getId();
        $title = (string) $post->getTitle();

        $stored = $this->entityManager->getConnection()->fetchOne(
            'SELECT encode(title, \'hex\') FROM symfony_demo_post WHERE id = ?',
            [$id],
        );

        self::assertNotSame(bin2hex($title), $stored);

        $this->entityManager->clear();
        $reloaded = $this->entityManager->find(Post::class, $id);

        self::assertInstanceOf(Post::class, $reloaded);
        self::assertSame($title, $reloaded->getTitle());
    }

    private function createPost(): Post
    {
        $author = $this->createUser('author');

        $post = new Post();
        $post->setTitle(self::unique('Encrypted title'));
        $post->setSlug(self::unique('encrypted-title'));
        $post->setSummary('Summary');
        $post->setContent('A content long enough for the validator.');
        $post->setAuthor($author);

        $this->entityManager->persist($post);

        return $post;
    }
}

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
use App\Entity\User;
use App\KeyManagement\PostTitleIndexer;
use App\Repository\PostRepository;

final class PostSearchTest extends DemoTestCase
{
    public function testItFindsASubstringAndDropsTheTrigramCollisions(): void
    {
        $author = $this->createUser('author');

        $target = $this->createPost($author, 'zqxwce target');
        $collision = $this->createPost($author, 'zqx qxw xwc wce');

        $this->entityManager->persist($target);
        $this->entityManager->persist($collision);
        $this->entityManager->flush();

        $indexer = self::getContainer()->get(PostTitleIndexer::class);
        $indexer->index($target);
        $indexer->index($collision);
        $this->entityManager->flush();

        $repository = self::getContainer()->get(PostRepository::class);

        $ids = array_map(
            static fn (Post $post): ?int => $post->getId(),
            $repository->findBySearchQuery('zqxwce'),
        );

        self::assertContains($target->getId(), $ids);
        self::assertNotContains($collision->getId(), $ids);

        $ids = array_map(
            static fn (Post $post): ?int => $post->getId(),
            $repository->findBySearchQuery('zqx'),
        );

        self::assertContains($target->getId(), $ids);
        self::assertContains($collision->getId(), $ids);
    }

    private function createPost(User $author, string $title): Post
    {
        $post = new Post();
        $post->setTitle($title);
        $post->setSlug(self::unique('search-title'));
        $post->setSummary('Summary');
        $post->setContent('A content long enough for the validator.');
        $post->setAuthor($author);

        return $post;
    }
}

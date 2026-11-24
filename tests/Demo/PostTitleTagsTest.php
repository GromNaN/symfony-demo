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
use App\KeyManagement\PostTitleIndexer;
use App\KeyManagement\TitleDecoy;

final class PostTitleTagsTest extends DemoTestCase
{
    public function testTheIndexerFillsOneTagPerTrigramAndOneDecoy(): void
    {
        $author = $this->createUser('author');

        $post = new Post();
        $post->setTitle('Lorem ipsum dolor sit amet');
        $post->setSlug(self::unique('tagged-title'));
        $post->setSummary('Summary');
        $post->setContent('A content long enough for the validator.');
        $post->setAuthor($author);

        $this->entityManager->persist($post);
        $this->entityManager->flush();

        $id = $post->getId();

        $indexer = self::getContainer()->get(PostTitleIndexer::class);
        $indexer->index($post);
        $this->entityManager->flush();

        $this->entityManager->clear();
        $reloaded = $this->entityManager->find(Post::class, $id);

        self::assertInstanceOf(Post::class, $reloaded);

        $index = self::getContainer()->get('app.index.post_title');
        $realTags = $index->allOf((string) $reloaded->getTitle());
        $storedTags = $reloaded->getTitleIndexes();

        self::assertNotEmpty($realTags);
        self::assertCount(\count($realTags) + 1, $storedTags);
        self::assertSame($realTags, \array_slice($storedTags, 0, \count($realTags)));

        $decoy = self::getContainer()->get(TitleDecoy::class);
        self::assertContains($decoy->tagForId($id), $storedTags);

        foreach ($storedTags as $tag) {
            self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $tag);
        }

        $count = $this->entityManager->getConnection()->fetchOne(
            'SELECT array_length(title_indexes, 1) FROM symfony_demo_post WHERE id = ?',
            [$id],
        );

        self::assertSame(\count($storedTags), (int) $count);
    }
}

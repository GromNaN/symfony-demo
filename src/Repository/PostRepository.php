<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Repository;

use App\Document\Post;
use App\Pagination\Paginator;
use Doctrine\Bundle\MongoDBBundle\ManagerRegistry;
use Doctrine\Bundle\MongoDBBundle\Repository\ServiceDocumentRepository;
use Doctrine\ODM\MongoDB\Iterator\Iterator;
use MongoDB\BSON\Regex;
use Symfony\Component\Clock\DatePoint;

use function Symfony\Component\String\u;

/**
 * This custom Doctrine repository contains some methods which are useful when
 * querying for blog post information.
 *
 * @template-extends ServiceDocumentRepository<Post>
 */
class PostRepository extends ServiceDocumentRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }

    public function findOneByTitle(string $title): ?Post
    {
        return $this->findOneBy(['title' => $title]);
    }

    public function findLatest(int $page = 1, ?string $tagName = null): Paginator
    {
        $queryBuilder = $this->createQueryBuilder()
            ->field('publishedAt')->lte(new DatePoint())
            ->sort('publishedAt', 'desc');

        if (null !== $tagName) {
            // Tags are embedded documents, the dot notation targets the name
            // field inside the embedded tag list.
            $queryBuilder->field('tags.name')->equals($tagName);
        }

        return new Paginator($queryBuilder)->paginate($page);
    }

    /**
     * Returns the names of the tags used by all the posts.
     *
     * The aggregation unwinds the embedded tag list and groups the names, so
     * each tag name is returned once, in alphabetical order.
     *
     * @return string[]
     */
    public function findDistinctTagNames(): array
    {
        $cursor = $this->dm->getDocumentCollection(Post::class)->aggregate([
            ['$unwind' => '$tags'],
            ['$group' => ['_id' => '$tags.name']],
            ['$sort' => ['_id' => 1]],
        ]);

        $tagNames = [];

        foreach ($cursor as $result) {
            if (!$result instanceof \stdClass) {
                continue;
            }

            $tagName = $result->_id ?? null;

            if (\is_string($tagName)) {
                $tagNames[] = $tagName;
            }
        }

        return $tagNames;
    }

    /**
     * @return Post[]
     */
    public function findBySearchQuery(string $query, int $limit = Paginator::PAGE_SIZE): array
    {
        $searchTerms = $this->extractSearchTerms($query);

        if (0 === \count($searchTerms)) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder();

        foreach ($searchTerms as $term) {
            $queryBuilder->addOr(
                $queryBuilder->expr()
                    ->field('title')->equals(new Regex(preg_quote((string) $term, '/'), 'i'))
            );
        }

        $result = $queryBuilder
            ->limit($limit)
            ->sort('publishedAt', 'desc')
            ->getQuery()
            ->execute();

        if (!$result instanceof Iterator) {
            throw new \UnexpectedValueException('The post search query did not return an iterator.');
        }

        $posts = [];

        foreach ($result as $post) {
            if ($post instanceof Post) {
                $posts[] = $post;
            }
        }

        return $posts;
    }

    /**
     * Transforms the search string into an array of search terms.
     *
     * @return string[]
     */
    private function extractSearchTerms(string $searchQuery): array
    {
        $terms = array_unique(u($searchQuery)->replaceMatches('/[[:space:]]+/', ' ')->trim()->split(' '));

        // ignore the search terms that are too short
        return array_filter($terms, static fn ($term) => 2 <= $term->length());
    }
}

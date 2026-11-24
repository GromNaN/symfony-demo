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

use App\Entity\Post;
use App\Entity\Tag;
use App\KeyManagement\TitleDecoy;
use App\Pagination\Paginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\KeyManagement\BlindIndexInterface;

use function Symfony\Component\String\u;

/**
 * This custom Doctrine repository contains some methods which are useful when
 * querying for blog post information.
 *
 * See https://symfony.com/doc/current/doctrine.html#querying-for-objects-the-repository
 *
 * @author Ryan Weaver <weaverryan@gmail.com>
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 *
 * @template-extends ServiceEntityRepository<Post>
 */
class PostRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        #[Autowire(service: 'app.index.post_title')]
        private readonly BlindIndexInterface $titleIndex,
        private readonly TitleDecoy $decoy,
    ) {
        parent::__construct($registry, Post::class);
    }

    public function findLatest(int $page = 1, ?Tag $tag = null): Paginator
    {
        $qb = $this->createQueryBuilder('p')
            ->addSelect('a', 't')
            ->innerJoin('p.author', 'a')
            ->leftJoin('p.tags', 't')
            ->where('p.publishedAt <= :now')
            ->orderBy('p.publishedAt', 'DESC')
            ->setParameter('now', new DatePoint())
        ;

        if (null !== $tag) {
            $qb->andWhere(':tag MEMBER OF p.tags')
                ->setParameter('tag', $tag);
        }

        return new Paginator($qb)->paginate($page);
    }

    /**
     * @return Post[]
     */
    public function findBySearchQuery(string $query, int $limit = Paginator::PAGE_SIZE): array
    {
        $searchTerms = $this->extractSearchTerms($query);

        if ([] === $searchTerms) {
            return [];
        }

        $connection = $this->getEntityManager()->getConnection();
        $metadata = $this->getClassMetadata();
        $table = $connection->quoteSingleIdentifier($metadata->getTableName());
        $idColumn = $connection->quoteSingleIdentifier($metadata->getColumnName('id'));
        $indexColumn = $connection->quoteSingleIdentifier($metadata->getColumnName('titleIndexes'));

        // One random decoy tag joins the real ones in the same parameter.
        // The database sees a single tag list and cannot tell which element
        // is the decoy. The titles are decrypted below to keep only the real
        // matches.
        $decoyTag = $this->decoy->randomTag();

        $ids = [];

        foreach ($searchTerms as $term) {
            $tags = $this->titleIndex->allOf($term);

            if ([] === $tags) {
                continue;
            }

            $tags[] = $decoyTag;
            $tagLiteral = '{'.implode(',', $tags).'}';

            $sql = \sprintf(
                'SELECT %s FROM %s WHERE %s && CAST(:tags AS text[])',
                $idColumn,
                $table,
                $indexColumn,
            );

            foreach ($connection->executeQuery($sql, ['tags' => $tagLiteral])->fetchFirstColumn() as $id) {
                $ids[(int) $id] = true;
            }
        }

        if ([] === $ids) {
            return [];
        }

        /** @var Post[] $posts */
        $posts = $this->createQueryBuilder('p')
            ->andWhere('p.id IN (:ids)')
            ->setParameter('ids', array_keys($ids))
            ->orderBy('p.publishedAt', 'DESC')
            ->getQuery()
            ->getResult()
        ;

        $needles = array_map(static fn (string $term): string => mb_strtolower($term), $searchTerms);

        // The tags narrow the candidates. Decrypt the titles to remove the
        // candidates that share the trigrams but not the searched fragment.
        $posts = array_filter($posts, static function (Post $post) use ($needles): bool {
            $title = mb_strtolower((string) $post->getTitle());

            foreach ($needles as $needle) {
                if (str_contains($title, $needle)) {
                    return true;
                }
            }

            return false;
        });

        return \array_slice($posts, 0, $limit);
    }

    /**
     * Transforms the search string into an array of search terms.
     *
     * @return list<string>
     */
    private function extractSearchTerms(string $searchQuery): array
    {
        $terms = array_unique(u($searchQuery)->replaceMatches('/[[:space:]]+/', ' ')->trim()->split(' '));

        // A trigram needs at least three characters.
        $terms = array_filter($terms, static fn ($term) => 3 <= $term->length());

        return array_values(array_map(static fn ($term): string => (string) $term, $terms));
    }
}

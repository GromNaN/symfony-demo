<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\KeyManagement;

use App\Entity\Post;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\KeyManagement\BlindIndexInterface;

/**
 * Fills the substring tags of a post title.
 *
 * The BlindIndexed attribute cannot write a covering projection, because it
 * fills one column with one tag. The application writes the list itself.
 */
final class PostTitleIndexer
{
    public function __construct(
        #[Autowire(service: 'app.index.post_title')]
        private readonly BlindIndexInterface $titleIndex,
        private readonly TitleDecoy $decoy,
    ) {
    }

    public function index(Post $post): void
    {
        $id = $post->getId();

        if (null === $id) {
            throw new \LogicException('Flush the post before indexing its title: the decoy tag depends on its id.');
        }

        $tags = $this->titleIndex->allOf((string) $post->getTitle());
        $tags[] = $this->decoy->tagForId($id);

        $post->setTitleIndexes($tags);
    }
}

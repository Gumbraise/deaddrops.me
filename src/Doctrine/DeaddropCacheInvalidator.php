<?php

namespace App\Doctrine;

use App\Entity\Deaddrop;
use App\Map\MarkerFinder;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * Any drop added, changed (status...) or removed makes the cached map clusters stale.
 */
#[AsEntityListener(event: Events::postPersist, method: 'invalidate', entity: Deaddrop::class)]
#[AsEntityListener(event: Events::postUpdate, method: 'invalidate', entity: Deaddrop::class)]
#[AsEntityListener(event: Events::postRemove, method: 'invalidate', entity: Deaddrop::class)]
final readonly class DeaddropCacheInvalidator
{
    public function __construct(
        #[Target('markers.cache')]
        private TagAwareCacheInterface $cache,
    ) {
    }

    public function invalidate(): void
    {
        $this->cache->invalidateTags([MarkerFinder::CACHE_TAG]);
    }
}

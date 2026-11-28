<?php

namespace App\Import\DeaddropsCom;

use App\Entity\Deaddrop;
use App\Entity\DeaddropImage;
use App\Enum\DeaddropSource;
use App\Enum\ImageKind;
use App\Repository\DeaddropRepository;
use App\Storage\DeaddropImageStorage;
use App\Storage\InvalidImageException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Middleware\Debug\DebugDataHolder;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Pulls drops from the public deaddrops.com database. Read-only: nothing is ever sent back to deaddrops.com.
 */
final readonly class DeaddropsComImporter
{
    public function __construct(
        #[Target('deaddrops_com.client')]
        private HttpClientInterface $deaddropsComClient,
        private DeaddropsComPageParser $parser,
        private DeaddropRepository $deaddropRepository,
        private DeaddropImageStorage $imageStorage,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
        /** Only in debug mode: keeps every query for the profiler, emptied between chunks. */
        #[Autowire('@?doctrine.debug_data_holder')]
        private ?DebugDataHolder $debugDataHolder = null,
    ) {
    }

    public function discoverHighestId(): ?int
    {
        return $this->parser->findHighestId($this->deaddropsComClient->request('GET', '')->getContent());
    }

    /**
     * @param callable(int $externalId, ?string $outcome): void|null $onProgress outcome is "created", "updated" or null when skipped
     */
    public function import(int $from, int $to, bool $withImages = true, int $concurrency = 6, ?callable $onProgress = null): ImportResult
    {
        $result = new ImportResult();

        foreach (array_chunk(range($from, $to), max(1, $concurrency)) as $ids) {
            // Requests of a chunk are sent concurrently, then processed one by one.
            /** @var array<int, ResponseInterface> $responses */
            $responses = [];
            foreach ($ids as $id) {
                $responses[$id] = $this->deaddropsComClient->request('GET', '', ['query' => ['page' => 'view', 'id' => $id]]);
            }

            foreach ($responses as $id => $response) {
                $outcome = null;
                try {
                    $imported = 200 === $response->getStatusCode() ? $this->parser->parse($response->getContent()) : null;
                    if (null !== $imported && $imported->externalId === $id) {
                        $outcome = $this->upsert($imported, $withImages);
                    }
                } catch (HttpExceptionInterface $e) {
                    $this->logger->warning('Drop page {id} could not be fetched: {message}', ['id' => $id, 'message' => $e->getMessage()]);
                }

                $result->record($outcome);
                if (null !== $onProgress) {
                    $onProgress($id, $outcome);
                }
            }

            $this->entityManager->flush();
            $this->entityManager->clear();
            $this->debugDataHolder?->reset();
            unset($responses);
            gc_collect_cycles();
        }

        return $result;
    }

    /**
     * @return 'created'|'updated'
     */
    public function upsert(ImportedDeaddrop $imported, bool $withImages = true): string
    {
        $deaddrop = $this->deaddropRepository->findOneByExternalId(DeaddropSource::DeaddropsCom, $imported->externalId);
        $outcome = null === $deaddrop ? 'created' : 'updated';

        if (null === $deaddrop) {
            $deaddrop = (new Deaddrop())
                ->setSource(DeaddropSource::DeaddropsCom)
                ->setExternalId($imported->externalId);
            if (null !== $imported->createdAt) {
                $deaddrop->setCreatedAt($imported->createdAt);
            }
            $this->entityManager->persist($deaddrop);
        }

        $deaddrop
            ->setName($imported->name)
            ->setType($imported->type)
            ->setSizeMb($imported->sizeMb)
            ->setLatitude($imported->latitude)
            ->setLongitude($imported->longitude)
            ->setAddress($imported->address)
            ->setCountryCode($imported->countryCode)
            ->setAbout($imported->about)
            ->touch();

        // Reports made on deaddrops.me win over an older status from deaddrops.com.
        if (null !== $imported->status) {
            $ours = $deaddrop->getStatusUpdatedAt();
            if (null === $ours || null === $imported->statusUpdatedAt || $imported->statusUpdatedAt > $ours) {
                $deaddrop->setStatus($imported->status, $imported->statusUpdatedAt ?? $ours);
            }
        }

        if ($withImages && $deaddrop->getImages()->isEmpty()) {
            $this->importImages($deaddrop, $imported);
        }

        return $outcome;
    }

    private function importImages(Deaddrop $deaddrop, ImportedDeaddrop $imported): void
    {
        foreach ($imported->imageUrls as $kind => $url) {
            try {
                $response = $this->deaddropsComClient->request('GET', $url, ['max_duration' => 30]);
                if (200 !== $response->getStatusCode()) {
                    continue;
                }
                $filename = $this->imageStorage->store($response->getContent());
                $deaddrop->addImage(new DeaddropImage(ImageKind::from($kind), $filename));
            } catch (HttpExceptionInterface|InvalidImageException $e) {
                $this->logger->notice('Picture {url} skipped: {message}', ['url' => $url, 'message' => $e->getMessage()]);
            }
        }
    }
}

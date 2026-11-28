<?php

namespace App\Deaddrop;

use App\Entity\Deaddrop;
use App\Entity\DeaddropImage;
use App\Entity\DeaddropReport;
use App\Entity\User;
use App\Event\LogbookSigned;
use App\Enum\DeaddropSource;
use App\Enum\DeaddropState;
use App\Enum\DeaddropStatus;
use App\Enum\ImageKind;
use App\Enum\LogType;
use App\Storage\DeaddropImageStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Writes on drops, shared by the website and the API. Drops added here stay on deaddrops.me.
 */
final readonly class DeaddropManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DeaddropImageStorage $imageStorage,
        #[Target('deaddrop_creation')]
        private RateLimiterFactoryInterface $deaddropCreationLimiter,
        #[Target('deaddrop_report')]
        private RateLimiterFactoryInterface $deaddropReportLimiter,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * @param array<value-of<ImageKind>, string> $pictures raw image contents, by kind
     *
     * @throws RateLimitExceededException
     * @throws \App\Storage\InvalidImageException
     */
    public function create(NewDeaddrop $data, User $author, array $pictures = []): Deaddrop
    {
        $this->throttle($this->deaddropCreationLimiter, $author);

        $deaddrop = (new Deaddrop())
            ->setSource(DeaddropSource::Local)
            ->setName(trim($data->name))
            ->setType($data->type ?? throw new \InvalidArgumentException('A type is required.'))
            ->setSizeMb($data->sizeMb)
            ->setLatitude($data->latitude ?? throw new \InvalidArgumentException('A latitude is required.'))
            ->setLongitude($data->longitude ?? throw new \InvalidArgumentException('A longitude is required.'))
            ->setAddress($this->nullIfBlank($data->address))
            ->setCountryCode($this->nullIfBlank($data->countryCode))
            ->setAbout($this->nullIfBlank($data->about))
            ->setAuthor($author)
            ->setState($data->state)
            ->setStatus(DeaddropStatus::Working);

        $stored = [];
        try {
            foreach ($pictures as $kind => $bytes) {
                $filename = $this->imageStorage->store($bytes);
                $stored[] = $filename;
                $deaddrop->addImage(new DeaddropImage(ImageKind::from($kind), $filename));
            }

            $this->entityManager->persist($deaddrop);
            $this->entityManager->persist(new DeaddropReport($deaddrop, LogType::Added, $author));
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            foreach ($stored as $filename) {
                $this->imageStorage->remove($filename);
            }

            throw $e;
        }

        return $deaddrop;
    }

    /**
     * Writes an entry in the logbook of a drop. Every entry but a note updates the status of the drop,
     * unless the drop got a newer status than the day of the visit.
     *
     * @param string|null $photo raw image contents
     *
     * @throws RateLimitExceededException
     * @throws \App\Storage\InvalidImageException
     */
    public function log(Deaddrop $deaddrop, LogType $type, User $author, ?string $comment = null, ?\DateTimeImmutable $visitedOn = null, ?string $photo = null): DeaddropReport
    {
        if (!\in_array($type, LogType::writable(), true)) {
            throw new \InvalidArgumentException(\sprintf('A visitor cannot write a "%s" entry.', $type->value));
        }

        $this->throttle($this->deaddropReportLimiter, $author);

        $report = new DeaddropReport($deaddrop, $type, $author, $this->nullIfBlank($comment), visitedOn: $visitedOn);
        $status = $type->status();
        $known = $deaddrop->getStatusUpdatedAt()?->setTime(0, 0);
        if (null !== $status && (null === $known || $report->getVisitedOn() >= $known)) {
            // A visit today is dated now, an older visit from its day.
            $visitedToday = $report->getVisitedOn() == $report->getCreatedAt()->setTime(0, 0);
            $deaddrop->setStatus($status, $visitedToday ? $report->getCreatedAt() : $report->getVisitedOn())->touch();
        }

        $filename = null === $photo ? null : $this->imageStorage->store($photo);
        $report->setPhoto($filename);

        try {
            $this->entityManager->persist($report);
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            if (null !== $filename) {
                $this->imageStorage->remove($filename);
            }

            throw $e;
        }

        $this->eventDispatcher->dispatch(new LogbookSigned($report));

        return $report;
    }

    /**
     * Publishes or hides a drop of its owner.
     */
    public function changeState(Deaddrop $deaddrop, DeaddropState $state): void
    {
        if ($deaddrop->getState() === $state) {
            return;
        }
        if (!$deaddrop->getState()->canBecome($state)) {
            throw new \DomainException(\sprintf('A %s drop cannot become %s.', strtolower($deaddrop->getState()->label()), strtolower($state->label())));
        }

        $deaddrop->setState($state)->touch();
        $this->entityManager->flush();
    }

    private function throttle(RateLimiterFactoryInterface $factory, User $user): void
    {
        $limit = $factory->create('user-'.$user->getId())->consume();
        if (!$limit->isAccepted()) {
            throw new RateLimitExceededException($limit->getRetryAfter());
        }
    }

    private function nullIfBlank(?string $value): ?string
    {
        $value = null === $value ? null : trim($value);

        return '' === $value ? null : $value;
    }
}

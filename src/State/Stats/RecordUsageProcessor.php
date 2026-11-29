<?php

namespace App\State\Stats;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\AppUsageDay;
use App\Repository\AppUsageDayRepository;
use App\State\Profile\CurrentUser;
use App\Stats\UsageInput;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<UsageInput, null>
 */
final readonly class RecordUsageProcessor implements ProcessorInterface
{
    public function __construct(
        private AppUsageDayRepository $usageRepository,
        private EntityManagerInterface $entityManager,
        private CurrentUser $currentUser,
        private ClockInterface $clock,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        \assert($data instanceof UsageInput);
        $user = $this->currentUser->get();
        $today = $this->clock->now()->setTime(0, 0);
        $day = null !== $data->day ? new \DateTimeImmutable($data->day) : $today;

        // The phone's local day may be one day off the server's, never more.
        if (abs($day->getTimestamp() - $today->getTimestamp()) > 2 * 86400) {
            throw new UnprocessableEntityHttpException('This day is too far from today.');
        }

        $usage = $this->usageRepository->findOneFor($user, $day);
        if (null === $usage) {
            $usage = new AppUsageDay($user, $day);
            $this->entityManager->persist($usage);
        }
        $usage->add($data->seconds);
        $this->entityManager->flush();

        return null;
    }
}

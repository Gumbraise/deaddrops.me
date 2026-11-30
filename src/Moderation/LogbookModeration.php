<?php

namespace App\Moderation;

use App\Entity\DeaddropReport;
use App\Entity\LogbookFlag;
use App\Entity\User;
use App\Enum\FlagReason;
use App\Mailer\ModerationMailer;
use App\Repository\LogbookFlagRepository;
use App\Storage\DeaddropImageStorage;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Reports on logbook entries. The entry disappears at once for whoever reported it, the moderators get an email to
 * remove or keep it, and enough reports hide its comment and picture for everyone until they decide.
 */
final readonly class LogbookModeration
{
    /** Distinct reports that hide an entry before any moderator looked at it. */
    public const int HIDE_AFTER = 3;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private LogbookFlagRepository $flagRepository,
        private ModerationMailer $mailer,
        private DeaddropImageStorage $imageStorage,
    ) {
    }

    public function flag(DeaddropReport $entry, User $reporter, FlagReason $reason, ?string $comment = null): void
    {
        if ($entry->getAuthor() === $reporter) {
            throw new \DomainException('You cannot report your own entry.');
        }
        if (null !== $this->flagRepository->findOne($entry, $reporter)) {
            return;
        }
        $comment = null === $comment || '' === trim($comment) ? null : trim($comment);
        $flag = new LogbookFlag($entry, $reporter, $reason, $comment);
        $this->entityManager->persist($flag);
        $this->entityManager->flush();

        if ($this->flagRepository->countFor($entry) >= self::HIDE_AFTER) {
            $entry->hide();
            $this->entityManager->flush();
        }
        $this->mailer->sendFlag($flag);
    }

    /**
     * The moderators agree with the reports: the comment and the picture go, the visit stays.
     */
    public function remove(DeaddropReport $entry): void
    {
        if (null !== $photo = $entry->getOriginalPhoto()) {
            $this->imageStorage->remove($photo);
        }
        $entry->removeContent();
        $this->flagRepository->removeFor($entry);
        $this->entityManager->flush();
    }

    /**
     * The moderators find nothing wrong: the entry shows again and its reports are dismissed.
     */
    public function keep(DeaddropReport $entry): void
    {
        $entry->unhide();
        $this->flagRepository->removeFor($entry);
        $this->entityManager->flush();
    }
}

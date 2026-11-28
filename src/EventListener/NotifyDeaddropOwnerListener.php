<?php

namespace App\EventListener;

use App\Event\LogbookSigned;
use App\Mailer\LogbookMailer;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Emails the owner of a drop each time someone else signs its logbook.
 * Imported drops have no owner on deaddrops.me, so nobody is notified for them.
 */
#[AsEventListener]
final readonly class NotifyDeaddropOwnerListener
{
    public function __construct(
        private LogbookMailer $mailer,
    ) {
    }

    public function __invoke(LogbookSigned $event): void
    {
        $owner = $event->entry->getDeaddrop()->getAuthor();
        if (null === $owner || $owner === $event->entry->getAuthor()) {
            return;
        }

        $this->mailer->sendNewEntry($event->entry);
    }
}

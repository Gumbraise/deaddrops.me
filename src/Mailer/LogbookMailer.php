<?php

namespace App\Mailer;

use App\Entity\DeaddropReport;
use App\Enum\LogType;
use App\Storage\DeaddropImageStorage;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Part\DataPart;

/**
 * Tells the owner of a drop that someone signed its logbook. Sent through Messenger like every email.
 */
final readonly class LogbookMailer
{
    public function __construct(
        private MailerInterface $mailer,
        private DeaddropImageStorage $imageStorage,
    ) {
    }

    public function sendNewEntry(DeaddropReport $entry): void
    {
        $deaddrop = $entry->getDeaddrop();
        $owner = $deaddrop->getAuthor() ?? throw new \LogicException('The drop has no owner.');
        $visitor = null === $entry->getAuthor() ? 'Someone' : '@'.$entry->getAuthor()->getUsername();

        $email = (new TemplatedEmail())
            ->to(new Address($owner->getEmail(), $owner->getUsername()))
            ->subject(\sprintf('%s %s', $visitor, self::action($entry->getType(), $deaddrop->getName())))
            ->htmlTemplate('emails/logbook_entry.html.twig');

        $photoCid = null;
        if (null !== $photo = $entry->getPhoto()) {
            // The bytes travel with the message: the worker may not see the picture storage.
            $part = (new DataPart((string) file_get_contents($this->imageStorage->path($photo)), 'photo.webp', 'image/webp'))->asInline();
            $email->addPart($part);
            $photoCid = $part->getContentId();
        }

        $email->context([
            'username' => $owner->getUsername(),
            'visitor' => $visitor,
            'action' => self::action($entry->getType(), $deaddrop->getName()),
            'entry' => $entry,
            'deaddrop' => $deaddrop,
            'photo_cid' => $photoCid,
        ]);

        $this->mailer->send($email);
    }

    private static function action(LogType $type, string $name): string
    {
        return match ($type) {
            LogType::Found => \sprintf('found your drop “%s”', $name),
            LogType::NotFound => \sprintf('could not find your drop “%s”', $name),
            LogType::Dead => \sprintf('reported your drop “%s” as dead', $name),
            LogType::Note, LogType::Added => \sprintf('left a note on your drop “%s”', $name),
        };
    }
}

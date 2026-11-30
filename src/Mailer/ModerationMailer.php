<?php

namespace App\Mailer;

use App\Entity\LogbookFlag;
use App\Repository\LogbookFlagRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Tells the moderators that a member reported a logbook entry, with a signed link to review it.
 */
final readonly class ModerationMailer
{
    /** How long the review link of an email stays valid. */
    private const string LINK_LIFETIME = '+30 days';

    public function __construct(
        private MailerInterface $mailer,
        private UrlGeneratorInterface $urlGenerator,
        private UriSigner $uriSigner,
        private LogbookFlagRepository $flagRepository,
        #[Autowire(env: 'MODERATION_EMAIL')]
        private string $moderationEmail,
    ) {
    }

    public function sendFlag(LogbookFlag $flag): void
    {
        $entry = $flag->getEntry();
        $this->mailer->send((new TemplatedEmail())
            ->to($this->moderationEmail)
            ->subject(\sprintf('Logbook entry reported: %s', $flag->getReason()->label()))
            ->htmlTemplate('emails/logbook_flag.html.twig')
            ->context([
                'flag' => $flag,
                'entry' => $entry,
                'reports' => $this->flagRepository->countFor($entry),
                'review_url' => $this->reviewUrl($entry->getId() ?? 0),
            ]));
    }

    public function reviewUrl(int $entryId): string
    {
        return $this->uriSigner->sign(
            $this->urlGenerator->generate('app_moderation_logbook', ['id' => $entryId], UrlGeneratorInterface::ABSOLUTE_URL),
            new \DateTimeImmutable(self::LINK_LIFETIME),
        );
    }
}

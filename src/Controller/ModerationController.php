<?php

namespace App\Controller;

use App\Entity\DeaddropReport;
use App\Moderation\LogbookModeration;
use App\Repository\LogbookFlagRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Where the moderators land from the email of a report: they remove the entry or keep it. The signed link is the
 * access; the action itself is a POST, so a mail client opening the link cannot trigger it.
 */
final class ModerationController extends AbstractController
{
    #[Route('/moderation/logbook/{id}', name: 'app_moderation_logbook', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function logbook(
        #[MapEntity] DeaddropReport $entry,
        Request $request,
        UriSigner $uriSigner,
        LogbookFlagRepository $flagRepository,
        LogbookModeration $moderation,
    ): Response {
        if (!$uriSigner->checkRequest($request)) {
            throw new AccessDeniedHttpException('This moderation link is invalid or has expired.');
        }

        $done = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('moderate-'.$entry->getId(), $request->request->getString('_token'))) {
                throw new AccessDeniedHttpException('Invalid form, reload the page.');
            }
            $decision = $request->request->getString('decision');
            if ('remove' === $decision) {
                $moderation->remove($entry);
                $done = 'removed';
            } elseif ('keep' === $decision) {
                $moderation->keep($entry);
                $done = 'kept';
            }
        }

        return $this->render('moderation/logbook.html.twig', [
            'entry' => $entry,
            'flags' => $flagRepository->findBy(['entry' => $entry], ['createdAt' => 'ASC']),
            'done' => $done,
            'action' => $request->getUri(),
        ]);
    }
}

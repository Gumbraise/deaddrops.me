<?php

namespace App\State;

use App\ApiResource\DeaddropView;
use App\Deaddrop\LocationPrecision;
use App\Entity\Deaddrop;
use App\Repository\DeaddropReportRepository;
use App\Security\DeaddropVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Builds the API view of a drop, leaving out members-only fields for anonymous visitors.
 */
final readonly class DeaddropViewFactory
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator,
        private DeaddropReportRepository $reportRepository,
    ) {
    }

    public function create(Deaddrop $deaddrop): DeaddropView
    {
        // Members see the details, except for a paid drop they have not unlocked
        $precise = $this->security->isGranted(DeaddropVoter::VIEW_DETAILS, $deaddrop);

        $view = new DeaddropView();
        $view->id = (int) $deaddrop->getId();
        $view->name = $deaddrop->getName();
        $view->type = $deaddrop->getType();
        $view->sizeMb = $deaddrop->getSizeMb();
        $view->status = $deaddrop->getStatus();
        $view->state = $deaddrop->getState();
        $view->statusUpdatedAt = $deaddrop->getStatusUpdatedAt();
        $view->countryCode = $deaddrop->getCountryCode();
        $view->countryName = null !== $view->countryCode && Countries::exists($view->countryCode) ? Countries::getName($view->countryCode, 'en') : null;
        $view->author = $deaddrop->getAuthor()?->getUsername();
        $view->createdAt = $deaddrop->getCreatedAt();
        $view->precise = $precise;
        $view->tokenPrice = $deaddrop->getTokenPrice();
        $view->locked = $deaddrop->isPaid() && !$precise;
        $view->latitude = $precise ? $deaddrop->getLatitude() : LocationPrecision::approximate($deaddrop->getLatitude());
        $view->longitude = $precise ? $deaddrop->getLongitude() : LocationPrecision::approximate($deaddrop->getLongitude());

        if ($precise) {
            $view->address = $deaddrop->getAddress();
            $view->about = $deaddrop->getAbout();
            $view->reportCount = $this->reportRepository->countFor($deaddrop);
            $view->images = [];
            foreach ($deaddrop->getImages() as $image) {
                $view->images[] = [
                    'kind' => $image->getKind()->value,
                    'url' => $this->urlGenerator->generate('app_deaddrop_image', ['filename' => $image->getFilename()], UrlGeneratorInterface::ABSOLUTE_URL),
                ];
            }
        }

        return $view;
    }
}

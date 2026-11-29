<?php

namespace App\Controller;

use App\Deaddrop\DeaddropSort;
use App\Deaddrop\DeaddropSummaries;
use App\DeaddropList\DeaddropListManager;
use App\DeaddropList\TooManyListsException;
use App\Entity\Deaddrop;
use App\Entity\DeaddropList;
use App\Entity\User;
use App\Form\AddToListType;
use App\Form\DeaddropListType;
use App\Geo\BoundingBox;
use App\Repository\DeaddropListRepository;
use App\Repository\DeaddropRepository;
use App\Security\PremiumVoter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The lists of drops of a subscriber on the website, in the modal over the map. Members who are not subscribed
 * are shown the subscription instead.
 */
#[IsGranted('ROLE_USER')]
final class DeaddropListController extends ModalController
{
    /** As many drops as the map lists at once. */
    private const int VISIBLE_LIMIT = 200;

    public function __construct(
        private readonly DeaddropListRepository $listRepository,
        private readonly DeaddropListManager $lists,
    ) {
    }

    #[Route('/lists', name: 'app_lists', defaults: ['_modal' => true], methods: ['GET', 'POST'])]
    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        if (!$this->isGranted(PremiumVoter::PREMIUM)) {
            return $this->redirectToRoute('app_premium', ['feature' => 'lists']);
        }

        $form = $this->createForm(DeaddropListType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                [$list] = $this->lists->create($user, (string) $form->get('name')->getData());

                return $this->redirectToRoute('app_list_show', ['id' => $list->getId()]);
            } catch (TooManyListsException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        $lists = $this->listRepository->findByOwner($user);

        return $this->renderModal($request, 'list/index.html.twig', [
            'lists' => $lists,
            'counts' => $this->listRepository->countItems(array_map(static fn (DeaddropList $list): int => (int) $list->getId(), $lists)),
            'form' => $form,
        ], new Response(status: $form->isSubmitted() && !$form->isValid() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK), title: 'Your lists');
    }

    /**
     * Adds drops to a list: all those visible on the map ("bbox") or one drop ("deaddrop").
     */
    #[Route('/lists/add', name: 'app_lists_add', defaults: ['_modal' => true], methods: ['GET', 'POST'])]
    public function add(Request $request, #[CurrentUser] User $user, DeaddropRepository $deaddropRepository): Response
    {
        if (!$this->isGranted(PremiumVoter::PREMIUM)) {
            return $this->redirectToRoute('app_premium', ['feature' => 'lists']);
        }

        $ids = $this->idsToAdd($request, $deaddropRepository);
        $lists = $this->listRepository->findByOwner($user);
        $form = $this->createForm(AddToListType::class, null, ['lists' => $lists]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $list = $form->get('list')->getData();
            $newName = trim((string) $form->get('newName')->getData());
            try {
                if ('' !== $newName) {
                    [$list, $added] = $this->lists->create($user, $newName, $ids);
                } else {
                    \assert($list instanceof DeaddropList);
                    $added = $this->lists->add($list, $ids);
                }
                $this->addFlash('success', \sprintf('%d %s added to "%s".', $added, 1 === $added ? 'drop' : 'drops', $list->getName()));

                return $this->redirectToRoute('app_list_show', ['id' => $list->getId()]);
            } catch (TooManyListsException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->renderModal($request, 'list/add.html.twig', [
            'form' => $form,
            'count' => \count($ids),
            'from_map' => !$request->query->has('deaddrop'),
            'lists' => $lists,
        ], new Response(status: $form->isSubmitted() && !$form->isValid() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK), title: 'Add to a list');
    }

    #[Route('/lists/{id}', name: 'app_list_show', requirements: ['id' => Requirement::DIGITS], defaults: ['_modal' => true], methods: ['GET', 'POST'])]
    public function show(Request $request, int $id, #[CurrentUser] User $user, DeaddropSummaries $summaries): Response
    {
        if (!$this->isGranted(PremiumVoter::PREMIUM)) {
            return $this->redirectToRoute('app_premium', ['feature' => 'lists']);
        }
        $list = $this->ownedList($id, $user);

        $rename = $this->createForm(DeaddropListType::class, ['name' => $list->getName()]);
        $rename->handleRequest($request);
        if ($rename->isSubmitted() && $rename->isValid()) {
            $this->lists->rename($list, (string) $rename->get('name')->getData());

            return $this->redirectToRoute('app_list_show', ['id' => $list->getId()]);
        }

        $sort = $request->query->getString('sort');
        $sort = \in_array($sort, DeaddropSort::VALUES, true) ? $sort : null;
        $latitude = $request->query->get('lat');
        $longitude = $request->query->get('lng');
        [$latitude, $longitude] = is_numeric($latitude) && is_numeric($longitude) ? [(float) $latitude, (float) $longitude] : [null, null];
        if (DeaddropSort::DISTANCE === $sort && null === $latitude) {
            $sort = null;
        }

        $deaddrops = array_values(array_filter($this->listRepository->findDeaddrops($list), static fn (Deaddrop $deaddrop): bool => $deaddrop->isVisibleTo($user)));

        return $this->renderModal($request, 'list/show.html.twig', [
            'list' => $list,
            'drops' => $summaries->finish($summaries->createAll($deaddrops, $user), $sort, $latitude, $longitude),
            'sort' => $sort,
            'position' => null === $latitude ? null : ['lat' => $latitude, 'lng' => $longitude],
            'rename' => $rename,
        ], title: $list->getName());
    }

    #[Route('/lists/{id}/delete', name: 'app_list_delete', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function delete(Request $request, int $id, #[CurrentUser] User $user): Response
    {
        $list = $this->ownedList($id, $user);
        if ($this->isCsrfTokenValid('delete-list-'.$list->getId(), $request->request->getString('_token'))) {
            $this->lists->delete($list);
        }

        return $this->redirectToRoute('app_lists');
    }

    #[Route('/lists/{id}/remove/{deaddropId}', name: 'app_list_remove', requirements: ['id' => Requirement::DIGITS, 'deaddropId' => Requirement::DIGITS], methods: ['POST'])]
    public function remove(Request $request, int $id, int $deaddropId, #[CurrentUser] User $user): Response
    {
        $list = $this->ownedList($id, $user);
        if ($this->isCsrfTokenValid('remove-from-list-'.$list->getId(), $request->request->getString('_token'))) {
            $this->lists->remove($list, $deaddropId);
        }

        return $this->redirectToRoute('app_list_show', ['id' => $list->getId()] + array_filter(['sort' => $request->query->getString('sort'), 'lat' => $request->query->getString('lat'), 'lng' => $request->query->getString('lng')]));
    }

    private function ownedList(int $id, User $user): DeaddropList
    {
        // Someone else's list: as if it did not exist.
        return $this->listRepository->findOneOwnedBy($id, $user) ?? throw new NotFoundHttpException('List not found.');
    }

    /**
     * @return list<int>
     */
    private function idsToAdd(Request $request, DeaddropRepository $deaddropRepository): array
    {
        if ($request->query->has('deaddrop')) {
            return [$request->query->getInt('deaddrop')];
        }

        try {
            $box = BoundingBox::fromString($request->query->getString('bbox'));
        } catch (\InvalidArgumentException) {
            return [];
        }

        return array_map(static fn (array $row): int => (int) $row['id'], $deaddropRepository->findMarkersInBounds($box, self::VISIBLE_LIMIT));
    }
}

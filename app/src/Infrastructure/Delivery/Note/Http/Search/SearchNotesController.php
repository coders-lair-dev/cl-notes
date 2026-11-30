<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Note\Http\Search;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class SearchNotesController extends AbstractController
{
    public function __construct(private readonly SearchNotesManager $searchNotesManager)
    {
    }

    #[Route('/search', name: 'note_search', methods: ['GET'])]
    public function search(Request $request): Response
    {
        $parameters = $this->searchNotesManager->getSearchData($request->query->all()['q'] ?? '');

        return $this->render('notes/search.html.twig', $parameters, new Response(
            status: $parameters['invalidQuery'] ? Response::HTTP_BAD_REQUEST : Response::HTTP_OK,
        ));
    }
}

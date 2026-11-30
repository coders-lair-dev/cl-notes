<?php

namespace App\Infrastructure\Delivery\Index\Http;

use App\Infrastructure\Delivery\Directory\Http\View\ViewDirectoryManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class IndexController extends AbstractController
{
    public function __construct(private readonly ViewDirectoryManager $viewDirectoryManager)
    {
    }

    #[Route('/', name: 'notes_index', methods: ['GET'])]
    public function index(): Response
    {
        try {
            $parameters = $this->viewDirectoryManager->getViewDirectoryData('');
        } catch (\Throwable $e) {
            throw new NotFoundHttpException(sprintf('Directory "%s" not found', ''), $e);
        }

        return $this->render('notes/directory.html.twig', $parameters);
    }
}

<?php

namespace App\Infrastructure\Delivery\Directory\Http\View;

use App\Domain\Common\Exception\NotesException;
use App\Infrastructure\Delivery\UserErrorMessage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class ViewDirectoryController extends AbstractController
{
    public function __construct(
        private readonly ViewDirectoryManager $viewDirectoryManager,
        private readonly UserErrorMessage $errors,
    ) {
    }

    #[Route('/dir/{path}', name: 'directory_view', requirements: ['path' => '.+'], methods: ['GET'])]
    public function viewDirectory(string $path): Response
    {
        try {
            $parameters = $this->viewDirectoryManager->getViewDirectoryData($path);
        } catch (NotesException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.directory.view_failed'));

            return $this->redirectToRoute('notes_index');
        }

        return $this->render('notes/directory.html.twig', $parameters);
    }
}

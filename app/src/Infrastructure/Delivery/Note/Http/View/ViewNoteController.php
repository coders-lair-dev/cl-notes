<?php

namespace App\Infrastructure\Delivery\Note\Http\View;

use App\Infrastructure\Delivery\UserErrorMessage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class ViewNoteController extends AbstractController
{
    public function __construct(
        private readonly ViewNoteManager $viewNoteManager,
        private readonly UserErrorMessage $errors,
    ) {
    }

    #[Route('/view/{path}', name: 'note_view', requirements: ['path' => '.+\.(md|json)'], methods: ['GET'])]
    public function view(string $path): Response
    {
        try {
            $viewNoteData = $this->viewNoteManager->getViewNoteData($path);;
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.view_failed'));

            return $this->redirectToRoute('notes_index');
        }

        return $this->render(
            view: 'notes/view.html.twig',
            parameters: $viewNoteData
        );
    }
}

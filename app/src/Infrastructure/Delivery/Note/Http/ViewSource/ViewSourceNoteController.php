<?php

namespace App\Infrastructure\Delivery\Note\Http\ViewSource;

use App\Infrastructure\Delivery\UserErrorMessage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class ViewSourceNoteController extends AbstractController
{
    public function __construct(
        private readonly ViewSourceNoteManager $viewSourceNoteManager,
        private readonly UserErrorMessage $errors,
    ) {
    }

    #[Route('/source/{path}', name: 'note_source', requirements: ['path' => '.+\.(md|json)'], methods: ['GET'])]
    public function source(string $path): Response
    {
        try {
            $noteData = $this->viewSourceNoteManager->getNoteData($path);
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.view_failed'));

            return $this->redirectToRoute('notes_index');
        }

        return $this->render(
            view: 'notes/source.html.twig',
            parameters: $noteData
        );
    }
}

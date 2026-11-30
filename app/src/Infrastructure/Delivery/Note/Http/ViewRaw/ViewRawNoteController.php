<?php

namespace App\Infrastructure\Delivery\Note\Http\ViewRaw;

use App\Infrastructure\Delivery\Note\Http\ViewRaw\Dto\ViewRawNoteRequestDto;
use App\Infrastructure\Delivery\UserErrorMessage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class ViewRawNoteController extends AbstractController
{
    public function __construct(
        private readonly ViewRawNoteManager $viewRawNoteManager,
        private readonly UserErrorMessage $errors,
    ) {
    }

    #[Route('/raw/{path}', name: 'note_raw', requirements: ['path' => '.+\.(md|json)'], methods: ['GET'])]
    public function raw(
        string $path,
        #[MapQueryString] ViewRawNoteRequestDto $viewRawNoteRequestDto
    ): Response {
        try {
            $noteData = $this->viewRawNoteManager->getRawNoteData($path, $viewRawNoteRequestDto);
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.view_failed'));

            return $this->redirectToRoute('notes_index');
        }

        return $noteData;
    }
}



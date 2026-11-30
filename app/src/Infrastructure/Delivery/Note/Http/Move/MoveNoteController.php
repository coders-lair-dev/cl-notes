<?php

namespace App\Infrastructure\Delivery\Note\Http\Move;

use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Exception\NotesException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Delivery\Note\Http\Move\Dto\MoveNoteRequestDto;
use App\Infrastructure\Delivery\UserErrorMessage;
use App\Infrastructure\Routing\NotesUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class MoveNoteController extends AbstractController
{
    public function __construct(
        private readonly NotesUrlGenerator $urls,
        private readonly UserErrorMessage $errors,
        private readonly MoveNoteManager $moveNoteManager
    ) {
    }

    #[Route('/move/{path}', name: 'note_move_form', requirements: ['path' => '.+\.(md|json)'], methods: ['GET'])]
    public function moveForm(string $path): Response
    {
        try {
            $moveFormData = $this->moveNoteManager->getMoveFormData($path);
        } catch (NotesException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.move_failed'));

            return $this->redirectToRoute('notes_index');
        }

        return $this->render(
            view: 'notes/move.html.twig',
            parameters: $moveFormData
        );
    }

    #[Route('/move/{path}', name: 'note_move', requirements: ['path' => '.+\.(md|json)'], methods: ['POST'])]
    public function move(
        string $path,
        #[MapRequestPayload] MoveNoteRequestDto $moveNoteRequestDto
    ): Response {
        try {
            $result = $this->moveNoteManager->move(
                path: $path,
                moveNoteRequestDto: $moveNoteRequestDto
            );
        } catch (InvalidCsrfTokenException $e) {
            throw new BadRequestHttpException($e->getMessage(), previous: $e);
        } catch (NoteNotFoundException|OnlyMdJsonFilesAllowedException|PathTraversalException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.move_failed'));

            return $this->redirectToRoute('notes_index');
        } catch (NotesException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.move_failed'));

            $url = $this->urls->tryGenerate('note_move_form', $path, ['activePath' => $path]);

            return $this->redirect($url ?? $this->urls->generate('notes_index'));
        }

        if ($result['warning'] !== null) {
            $this->addFlash('warning', ['key' => $result['warning']]);
        }

        return $this->redirect($this->urls->generate('note_view', $result['parameters']['path'], [
            'activePath' => $result['parameters']['activePath'],
        ]));
    }
}

<?php

namespace App\Infrastructure\Delivery\Note\Http\Delete;

use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Exception\NotesException;
use App\Infrastructure\Delivery\Note\Http\Delete\Dto\DeleteNoteRequestDto;
use App\Infrastructure\Delivery\UserErrorMessage;
use App\Infrastructure\Routing\NotesUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class DeleteNoteController extends AbstractController
{
    public function __construct(
        private readonly NotesUrlGenerator $urls,
        private readonly UserErrorMessage $errors,
        private readonly DeleteNoteManager $deleteNoteManager
    ) {
    }

    #[Route('/delete/{path}', name: 'note_delete_form', requirements: ['path' => '.+\.(md|json)'], methods: ['GET'])]
    public function deleteForm(string $path): Response
    {
        try {
            $formData = $this->deleteNoteManager->getDeleteForm($path);
        } catch (NotesException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.delete_failed'));

            return $this->redirectToRoute('notes_index');
        }

        return $this->render(
            view: 'notes/delete.html.twig',
            parameters: $formData
        );
    }

    #[Route('/delete/{path}', name: 'note_delete', requirements: ['path' => '.+\.(md|json)'], methods: ['POST'])]
    public function delete(
        string $path,
        #[MapRequestPayload] DeleteNoteRequestDto $deleteNoteRequestDto
    ): Response {
        try {
            $redirect = $this->deleteNoteManager->delete($path, $deleteNoteRequestDto);
        } catch (InvalidCsrfTokenException $e) {
            throw new BadRequestHttpException($e->getMessage(), previous: $e);
        } catch (NotesException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.delete_failed'));

            $url = $this->urls->tryGenerate('note_delete_form', $path, ['activePath' => $path]);

            return $this->redirect($url ?? $this->urls->generate('notes_index'));
        }

        if ($redirect['warning'] !== null) {
            $this->addFlash('warning', ['key' => $redirect['warning']]);
        }

        if ($redirect['route'] === 'notes_index') {
            return $this->redirectToRoute('notes_index');
        }

        return $this->redirect($this->urls->generate($redirect['route'], $redirect['parameters']['path'], [
            'activePath' => $redirect['parameters']['activePath'],
        ]));
    }
}

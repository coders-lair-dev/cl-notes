<?php

namespace App\Infrastructure\Delivery\Note\Http\Rename;

use App\Infrastructure\Delivery\Note\Http\Rename\Dto\RenameNoteRequestDto;
use App\Infrastructure\Delivery\UserErrorMessage;
use App\Infrastructure\Routing\NotesUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class RenameNoteController extends AbstractController
{
    public function __construct(
        private readonly NotesUrlGenerator $urls,
        private readonly UserErrorMessage $errors,
        private readonly RenameNoteManager $renameNoteManager
    ) {
    }

    #[Route('/rename/{path}', name: 'note_rename_form', requirements: ['path' => '.+\.(md|json)'], methods: ['GET'])]
    public function renameForm(string $path): Response
    {
        try {
            $renamableFormData = $this->renameNoteManager->getRenamableFormData($path);
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.rename_failed'));

            return $this->redirectToRoute('notes_index');
        }

        return $this->render(
            view: 'notes/rename.html.twig',
            parameters: $renamableFormData
        );
    }

    #[Route('/rename/{path}', name: 'note_rename', requirements: ['path' => '.+\.(md|json)'], methods: ['POST'])]
    public function rename(
        string $path,
        #[MapRequestPayload] RenameNoteRequestDto $renameNoteRequestDto
    ): Response {
        try {
            $result = $this->renameNoteManager->rename($path, $renameNoteRequestDto);
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.rename_failed'));

            $url = $this->urls->tryGenerate('note_rename_form', $path, ['activePath' => $path]);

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

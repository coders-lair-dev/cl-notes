<?php

namespace App\Infrastructure\Delivery\Note\Http\Edit;

use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Exception\NotesException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Delivery\Note\Http\Edit\Dto\EditNoteRequestDto;
use App\Infrastructure\Delivery\UserErrorMessage;
use App\Infrastructure\Routing\NotesUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class EditNoteController extends AbstractController
{
    public function __construct(
        private readonly NotesUrlGenerator $urls,
        private readonly UserErrorMessage $errors,
        private readonly EditNoteManager $editNoteManager,
    ) {
    }

    #[Route('/edit/{path}', name: 'note_replace', requirements: ['path' => '.+\.(md|json)'], methods: ['POST'])]
    public function replace(
        string $path,
        #[MapRequestPayload] EditNoteRequestDto $editNoteRequestDto
    ): Response {
        try {
            $warning = $this->editNoteManager->replace($path, $editNoteRequestDto);
        } catch (InvalidCsrfTokenException $e) {
            throw new BadRequestHttpException($e->getMessage(), previous: $e);
        } catch (NoteNotFoundException|OnlyMdJsonFilesAllowedException|PathTraversalException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.edit_failed'));

            return $this->redirectToRoute('notes_index');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.edit_failed'));

            $url = $this->urls->tryGenerate('note_edit', $path, ['activePath' => $path]);

            return $this->redirect($url ?? $this->urls->generate('notes_index'));
        }

        if ($warning !== null) {
            $this->addFlash('warning', ['key' => $warning]);
        }

        return $this->redirect($this->urls->generate('note_view', $path, ['activePath' => $path]));
    }

    #[Route('/edit/{path}', name: 'note_edit', requirements: ['path' => '.+\.(md|json)'], methods: ['GET'])]
    public function edit(string $path): Response
    {
        try {
            $noteData = $this->editNoteManager->edit($path);
        } catch (NotesException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.edit_failed'));

            return $this->redirectToRoute('notes_index');
        }

        return $this->render('notes/edit.html.twig', $noteData);
    }
}

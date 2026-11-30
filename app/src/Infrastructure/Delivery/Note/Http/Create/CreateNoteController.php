<?php

namespace App\Infrastructure\Delivery\Note\Http\Create;

use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Exception\NotesException;
use App\Infrastructure\Delivery\Note\Http\Create\Dto\CreateNoteRequestDto;
use App\Infrastructure\Delivery\UserErrorMessage;
use App\Infrastructure\Routing\NotesUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class CreateNoteController extends AbstractController
{
    public function __construct(
        private readonly NotesUrlGenerator $urls,
        private readonly CreateNoteManager $createNoteManager,
        private readonly UserErrorMessage $errors,
    ) {
    }

    #[Route('/new-file', name: 'note_create_form_root', methods: ['GET'])]
    public function createFileFormRoot(): Response
    {
        return $this->render(
            view: 'notes/create_file.html.twig',
            parameters: $this->createNoteManager->createFileFormRoot()
        );
    }

    #[Route('/new-file/{path}', name: 'note_create_form', requirements: ['path' => '.+'], methods: ['GET'])]
    public function createFileForm(string $path): Response
    {
        try {
            $parameters = $this->createNoteManager->createFileForm($path);
        } catch (NotesException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.create_failed'));

            return $this->redirectToRoute('notes_index');
        }

        return $this->render(
            view: 'notes/create_file.html.twig',
            parameters: $parameters
        );
    }

    #[Route('/new-file/{path}', name: 'note_create', requirements: ['path' => '.*'], methods: ['POST'])]
    public function createFile(
        string $path,
        #[MapRequestPayload]
        CreateNoteRequestDto $createNoteRequestDto
    ): Response {
        try {
            $result = $this->createNoteManager->createFile($path, $createNoteRequestDto);
        } catch (InvalidCsrfTokenException $e) {
            throw new BadRequestHttpException($e->getMessage(), previous: $e);
        } catch (NotesException $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.note.create_failed'));

            if ($path === '') {
                return $this->redirectToRoute('note_create_form_root');
            }

            $url = $this->urls->tryGenerate('note_create_form', $path, ['activePath' => $path]);

            return $this->redirect($url ?? $this->urls->generate('notes_index'));
        }

        if ($result['warning'] !== null) {
            $this->addFlash('warning', ['key' => $result['warning']]);
        }

        return $this->redirect($this->urls->generate('note_edit', $result['parameters']['path'], [
            'activePath' => $result['parameters']['activePath'],
        ]));
    }
}

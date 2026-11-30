<?php

namespace App\Infrastructure\Delivery\Directory\Http\Delete;

use App\Infrastructure\Delivery\Directory\Http\Delete\Dto\DeleteDirectoryRequestDto;
use App\Infrastructure\Delivery\UserErrorMessage;
use App\Infrastructure\Routing\NotesUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class DeleteDirectoryController extends AbstractController
{
    public function __construct(
        private readonly NotesUrlGenerator $urls,
        private readonly DeleteDirectoryManager $deleteDirectoryManager,
        private readonly UserErrorMessage $errors,
    ) {
    }

    #[Route('/delete-dir/{path}', name: 'directory_delete_form', requirements: ['path' => '.+'], methods: ['GET'])]
    public function deleteForm(string $path): Response
    {
        try {
            $parameters = $this->deleteDirectoryManager->getDeleteForm($path);
        } catch (\Throwable $e) {
            throw new NotFoundHttpException(sprintf('Directory "%s" not found', $path), $e);
        }

        return $this->render('notes/delete_directory.html.twig', $parameters);
    }

    #[Route('/delete-dir/{path}', name: 'directory_delete', requirements: ['path' => '.+'], methods: ['POST'])]
    public function delete(
        string $path,
        #[MapRequestPayload(acceptFormat: 'form')]
        DeleteDirectoryRequestDto $requestDto,
    ): Response {
        try {
            $redirect = $this->deleteDirectoryManager->delete($path, $requestDto);
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.directory.delete_failed'));

            $url = $this->urls->tryGenerate('directory_delete_form', $path, ['activePath' => $path]);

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

<?php

namespace App\Infrastructure\Delivery\Directory\Http\Rename;

use App\Infrastructure\Delivery\Directory\Http\Rename\Dto\RenameDirectoryRequestDto;
use App\Infrastructure\Delivery\UserErrorMessage;
use App\Infrastructure\Routing\NotesUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class RenameDirectoryController extends AbstractController
{
    public function __construct(
        private readonly NotesUrlGenerator $urls,
        private readonly RenameDirectoryManager $renameDirectoryManager,
        private readonly UserErrorMessage $errors,
    ) {
    }

    #[Route('/rename-dir/{path}', name: 'directory_rename_form', requirements: ['path' => '.+'], methods: ['GET'])]
    public function renameForm(string $path): Response
    {
        try {
            $parameters = $this->renameDirectoryManager->getRenamableFormData($path);
        } catch (\Throwable $e) {
            throw new NotFoundHttpException(sprintf('Directory "%s" not found', $path), $e);
        }

        return $this->render('notes/rename_directory.html.twig', $parameters);
    }

    #[Route('/rename-dir/{path}', name: 'directory_rename', requirements: ['path' => '.+'], methods: ['POST'])]
    public function rename(
        string $path,
        #[MapRequestPayload(acceptFormat: 'form')]
        RenameDirectoryRequestDto $requestDto,
    ): Response {
        try {
            $result = $this->renameDirectoryManager->rename($path, $requestDto);
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.directory.rename_failed'));

            $url = $this->urls->tryGenerate('directory_rename_form', $path, ['activePath' => $path]);

            return $this->redirect($url ?? $this->urls->generate('notes_index'));
        }

        if ($result['warning'] !== null) {
            $this->addFlash('warning', ['key' => $result['warning']]);
        }

        return $this->redirect($this->urls->generate('directory_view', $result['parameters']['path'], [
            'activePath' => $result['parameters']['activePath'],
        ]));
    }
}

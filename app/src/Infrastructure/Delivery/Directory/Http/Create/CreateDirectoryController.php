<?php

namespace App\Infrastructure\Delivery\Directory\Http\Create;

use App\Infrastructure\Delivery\Directory\Http\Create\Dto\CreateDirectoryRequestDto;
use App\Infrastructure\Delivery\UserErrorMessage;
use App\Infrastructure\Routing\NotesUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class CreateDirectoryController extends AbstractController
{
    public function __construct(
        private readonly NotesUrlGenerator $urls,
        private readonly CreateDirectoryManager $createDirectoryManager,
        private readonly UserErrorMessage $errors,
    ) {
    }

    #[Route('/new-dir', name: 'directory_create_form_root', methods: ['GET'])]
    public function createDirectoryFormRoot(): Response
    {
        return $this->render(
            'notes/create_directory.html.twig',
            $this->createDirectoryManager->createDirectoryFormRoot()
        );
    }

    #[Route('/new-dir/{path}', name: 'directory_create_form', requirements: ['path' => '.+'], methods: ['GET'])]
    public function createDirectoryForm(string $path): Response
    {
        try {
            $parameters = $this->createDirectoryManager->createDirectoryForm($path);
        } catch (\Throwable $e) {
            throw new NotFoundHttpException(sprintf('Directory "%s" not found', $path), $e);
        }

        return $this->render('notes/create_directory.html.twig', $parameters);
    }

    #[Route('/new-dir/{path}', name: 'directory_create', requirements: ['path' => '.*'], methods: ['POST'])]
    public function createDirectory(
        string $path,
        #[MapRequestPayload(acceptFormat: 'form')]
        CreateDirectoryRequestDto $requestDto,
    ): Response {
        try {
            $result = $this->createDirectoryManager->createDirectory($path, $requestDto);
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.directory.create_failed'));
            if ($path === '') {
                return $this->redirectToRoute('directory_create_form_root');
            }

            $url = $this->urls->tryGenerate('directory_create_form', $path, ['activePath' => $path]);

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

<?php

namespace App\Application\Git;

use App\Infrastructure\Persistence\Git\GitNotesRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final readonly class PushUC
{
    public function __construct(
        private CsrfTokenManagerInterface $csrfTokenManager,
        private GitNotesRepository $git,
    ) {
    }

    /**
     * @throws \RuntimeException If CSRF validation or the Git operation fails.
     */
    public function push(Request $request): void
    {
        $this->checkCsrf($request);

        $this->git->push();
    }

    private function checkCsrf(Request $request): void
    {
        $token = $request->request->get('_token');

        $csrfToken = new CsrfToken('git_push', $token);
        if (!$this->csrfTokenManager->isTokenValid($csrfToken)) {
            throw new NotFoundHttpException('Invalid CSRF token');
        }
    }
}

<?php

namespace App\Domain\Common\Services;

use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final readonly class CsrfChecker
{
    public function __construct(
        private CsrfTokenManagerInterface $tokenManager,
    ) {
    }


    /**
     * @throws InvalidCsrfTokenException
     */
    public function check(CsrfTokenId $csrfTokenId, string $token): void
    {
        $csrfToken = new CsrfToken(id: $csrfTokenId->value, value: $token);

        if (!$this->tokenManager->isTokenValid($csrfToken)) {
            throw new InvalidCsrfTokenException();
        }
    }
}

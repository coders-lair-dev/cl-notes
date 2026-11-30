<?php

namespace App\Domain\Common\Exception;

use Symfony\Component\HttpFoundation\Response;

final class InvalidCsrfTokenException extends NotesException
{
    private const string MESSAGE = 'Invalid CSRF token';

    public function __construct(string $message = '')
    {
        parent::__construct(
            message: empty($message) ? self::MESSAGE : $message,
            code: Response::HTTP_FORBIDDEN
        );
    }
}

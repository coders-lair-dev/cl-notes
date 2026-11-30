<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Locale;

use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Services\CsrfChecker;
use App\Infrastructure\Routing\NotesUrlGenerator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class LocaleManager
{
    private const array RETURN_PARAMETERS = [
        'notes_index' => [],
        'directory_view' => ['path', 'activePath'],
        'directory_create_form_root' => [],
        'directory_create_form' => ['path', 'activePath'],
        'directory_rename_form' => ['path', 'activePath'],
        'directory_delete_form' => ['path', 'activePath'],
        'note_view' => ['path', 'activePath'],
        'note_edit' => ['path', 'activePath'],
        'note_source' => ['path', 'activePath'],
        'note_create_form_root' => [],
        'note_create_form' => ['path', 'activePath'],
        'note_rename_form' => ['path', 'activePath'],
        'note_move_form' => ['path', 'activePath'],
        'note_delete_form' => ['path', 'activePath'],
        'note_search' => ['q'],
        'git_log' => [],
    ];

    /** @param list<string> $enabledLocales */
    public function __construct(
        private CsrfChecker $csrfChecker,
        private NotesUrlGenerator $urls,
        #[Autowire('%kernel.enabled_locales%')]
        private array $enabledLocales,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @return array{location: string, cookie: Cookie}
     * @throws InvalidCsrfTokenException
     */
    public function select(array $input, bool $secure): array
    {
        $locale = $input['locale'] ?? null;
        if (!\in_array($locale, $this->enabledLocales, true)) {
            throw new BadRequestHttpException();
        }

        $token = $input['_token'] ?? null;
        if (!\is_string($token)) {
            throw new InvalidCsrfTokenException();
        }
        $this->csrfChecker->check(CsrfTokenId::uiLocale(), $token);

        return [
            'location' => $this->returnUrl($input['returnTo'] ?? null),
            'cookie' => Cookie::create(
                LocaleSubscriber::COOKIE,
                $locale,
                new \DateTimeImmutable('+1 year'),
                path: '/',
                secure: $secure,
                httpOnly: true,
                sameSite: Cookie::SAMESITE_LAX,
            ),
        ];
    }

    private function returnUrl(mixed $returnTo): string
    {
        $home = $this->urls->generate('notes_index');
        $target = \is_string($returnTo) ? json_decode($returnTo, associative: true) : null;
        $route = \is_array($target) ? ($target['returnRoute'] ?? null) : null;
        if (!\is_string($route) || !isset(self::RETURN_PARAMETERS[$route])) {
            return $home;
        }

        $parameters = [];
        foreach (self::RETURN_PARAMETERS[$route] as $name) {
            if (!\array_key_exists($name, $target) && $name !== 'path') {
                continue;
            }

            $value = $target[$name] ?? null;
            if (!\is_string($value)
                || ($name === 'path' && ($value === '' || !$this->isRelativePath($value)))
                || ($name === 'activePath' && !$this->isRelativePath($value))
            ) {
                return $home;
            }
            $parameters[$name] = $value;
        }

        $path = $parameters['path'] ?? null;
        unset($parameters['path']);

        return $this->urls->tryGenerate($route, $path, $parameters) ?? $home;
    }

    private function isRelativePath(string $path): bool
    {
        return !str_starts_with($path, '/')
            && !preg_match('~[\x00-\x1F\x7F]|(?:\A|/)\.{1,2}(?:/|\z)~', $path);
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Routing;

use Symfony\Component\Routing\Exception\InvalidParameterException;
use Symfony\Component\Routing\Exception\LogicException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

final readonly class NotesUrlGenerator
{
    private const string PATH_PLACEHOLDER = 'notes-url.md';

    public function __construct(private RouterInterface $router)
    {
    }

    /** @param array<string, string|int> $query */
    public function generate(string $route, ?string $path = null, array $query = []): string
    {
        $definition = $this->router->getRouteCollection()->get($route)
            ?? throw new RouteNotFoundException(sprintf('Route "%s" does not exist.', $route));
        $pattern = $definition->getPath();
        $compiled = $definition->compile();
        $expectedVariables = $path === null ? [] : ['path'];

        if ($compiled->getVariables() !== $expectedVariables
            || ($path !== null && !str_ends_with($pattern, '/{path}'))
        ) {
            throw new LogicException(sprintf('Route "%s" has an unsupported URL structure.', $route));
        }

        // Symfony encodes the route and then normalizes encoded slashes, including a literal %2F.
        $url = $this->router->generate(
            $route,
            $path === null ? [] : ['path' => self::PATH_PLACEHOLDER],
            UrlGeneratorInterface::ABSOLUTE_PATH,
        );
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')
            || strpbrk($url, '?#\\') !== false || preg_match('/[\x00-\x20\x7f]/', $url)
        ) {
            throw new LogicException(sprintf('Route "%s" did not generate an internal URL path.', $route));
        }

        if ($path !== null && !str_ends_with($url, '/'.self::PATH_PLACEHOLDER)) {
            throw new LogicException(sprintf('Route "%s" did not generate a terminal path parameter.', $route));
        }

        foreach ($query as $name => $value) {
            if (!\is_string($name) || !preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $name)
                || (!\is_string($value) && !\is_int($value))
            ) {
                throw new InvalidParameterException('Expected a named string or integer query parameter.');
            }
        }

        if ($path !== null) {
            $segments = explode('/', $path);
            $routePath = substr($pattern, 0, -strlen('{path}')).$path;
            $matches = preg_match($compiled->getRegex(), $routePath);
            if ($matches === false
                && (preg_last_error() !== \PREG_BAD_UTF8_ERROR || mb_check_encoding($path, 'UTF-8'))
            ) {
                throw new LogicException(sprintf('Could not validate the path requirement for route "%s".', $route));
            }
            if ($matches !== 1 || str_starts_with($path, '/') || str_contains($path, "\0")
                || \in_array('.', $segments, true) || \in_array('..', $segments, true)
            ) {
                throw new UnrepresentablePathException(sprintf('The path cannot be represented by route "%s".', $route));
            }

            $url = substr($url, 0, -strlen(self::PATH_PLACEHOLDER))
                .implode('/', array_map(rawurlencode(...), $segments));
        }

        return $query === [] ? $url : $url.'?'.http_build_query($query, '', '&', \PHP_QUERY_RFC3986);
    }

    /** @param array<string, string|int> $query */
    public function tryGenerate(string $route, ?string $path = null, array $query = []): ?string
    {
        try {
            return $this->generate($route, $path, $query);
        } catch (UnrepresentablePathException) {
            return null;
        }
    }
}

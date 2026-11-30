<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Locale;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\AcceptHeader;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 40)]
final readonly class LocaleSubscriber
{
    public const string COOKIE = 'cl_notes_locale';

    /** @param list<string> $enabledLocales */
    public function __construct(
        #[Autowire('%kernel.enabled_locales%')]
        private array $enabledLocales,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            // Symfony duplicates the request, including its locale, for the error controller.
            return;
        }

        $request = $event->getRequest();
        $selected = $request->cookies->all()[self::COOKIE] ?? null;
        if (\in_array($selected, $this->enabledLocales, true)) {
            $request->setLocale($selected);

            return;
        }

        // Request::getPreferredLanguage() also considers entries with quality zero.
        $accepted = AcceptHeader::fromString($request->headers->get('Accept-Language'));
        $preferred = new AcceptHeader(array_filter(
            $accepted->all(),
            static fn ($language): bool => $language->getQuality() > 0,
        ));
        $negotiation = clone $request;
        $negotiation->headers->set('Accept-Language', (string) $preferred);
        $request->setLocale($negotiation->getPreferredLanguage($this->enabledLocales) ?? $request->getDefaultLocale());
    }
}

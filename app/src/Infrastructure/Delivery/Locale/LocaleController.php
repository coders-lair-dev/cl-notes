<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Locale;

use App\Domain\Common\Exception\InvalidCsrfTokenException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class LocaleController extends AbstractController
{
    public function __construct(private readonly LocaleManager $localeManager)
    {
    }

    #[Route('/ui/locale', name: 'ui_locale', methods: ['POST'])]
    public function select(Request $request): Response
    {
        try {
            $selection = $this->localeManager->select($request->request->all(), $request->isSecure());
        } catch (InvalidCsrfTokenException $exception) {
            throw new BadRequestHttpException(previous: $exception);
        }

        $response = $this->redirect($selection['location'], Response::HTTP_SEE_OTHER);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->setCookie($selection['cookie']);

        return $response;
    }
}

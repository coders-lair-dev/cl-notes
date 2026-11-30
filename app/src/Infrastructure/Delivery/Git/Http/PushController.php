<?php

namespace App\Infrastructure\Delivery\Git\Http;

use App\Application\Git\PushUC;
use App\Infrastructure\Delivery\UserErrorMessage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class PushController extends AbstractController
{
    public function __construct(private readonly UserErrorMessage $errors)
    {
    }

    #[Route('/git/push', name: 'git_push', methods: ['POST'])]
    public function push(Request $request, PushUC $pushUC): Response
    {
        try {
            $pushUC->push($request);
            $this->addFlash('success', ['key' => 'git.push.success']);
        } catch (NotFoundHttpException) {
            $this->addFlash('error', ['key' => 'error.csrf']);
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->errors->fromException($e, 'error.git.push.failed'));
        }

        return $this->redirectToRoute('git_log');
    }
}

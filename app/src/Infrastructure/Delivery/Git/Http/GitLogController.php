<?php

namespace App\Infrastructure\Delivery\Git\Http;

use App\Application\Git\GitLogUC;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class GitLogController extends AbstractController
{
    #[Route('/log', name: 'git_log', methods: ['GET'])]
    public function log(GitLogUC $gitLogUC): Response
    {
        $data = $gitLogUC->getLog(50);

        return $this->render('notes/log.html.twig', [
            'commits' => $data['commits'],
            'hasRemote' => $data['hasRemote'],
            'unpushedCount' => $data['unpushedCount'],
            'tree' => $data['tree'],
            'activePath' => '',
        ]);
    }
}

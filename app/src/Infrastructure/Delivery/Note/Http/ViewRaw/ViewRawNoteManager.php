<?php

namespace App\Infrastructure\Delivery\Note\Http\ViewRaw;

use App\Application\Note\ReadNoteUC;
use App\Domain\Common\Exception\NotesException;
use App\Infrastructure\Delivery\Note\Http\ViewRaw\Dto\ViewRawNoteRequestDto;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

final readonly class ViewRawNoteManager
{
    public function __construct(private ReadNoteUC $readNoteUC)
    {
    }

    /**
     * @throws NotesException
     */
    public function getRawNoteData(string $path, ViewRawNoteRequestDto $viewRawNoteRequestDto):Response
    {
        $response = new Response($this->readNoteUC->readRaw($path));
        $response->headers->set('Content-Type', 'text/plain; charset=utf-8');

        if ($viewRawNoteRequestDto->download) {
            $filename = basename($path);
            $filename = preg_replace('/\p{Cc}/u', '_', str_replace('\\', '_', $filename))
                ?? 'download.'.pathinfo($filename, PATHINFO_EXTENSION);
            // A distinct ASCII fallback lets Symfony carry literal percent signs in filename*.
            $fallback = preg_replace('/[^\x20-\x7e]+|%/', '_', $filename);
            $response->headers->set(
                key: 'Content-Disposition',
                values: $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $filename, $fallback),
            );
        }

        return $response;
    }
}

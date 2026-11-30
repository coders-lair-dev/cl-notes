<?php

namespace App\Application\Note;

use App\Domain\Common\Services\FileSizeFormatter;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\NoteReadException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\NotePathResolver;
use App\Domain\Note\Service\NoteReader;
use App\Domain\Note\Service\NoteRenderer;
use App\Domain\Note\Service\NotesTree;
use League\CommonMark\Exception\CommonMarkException;

final readonly class ReadNoteUC
{
    public function __construct(
        private NotesTree $notesTree,
        private NoteReader $noteReader,
        private NoteRenderer $noteRenderer,
        private FileSizeFormatter $fileSizeFormatter,
        private NotePathResolver $pathResolver,
    ) {
    }

    /**
     * @throws NoteNotFoundException
     * @throws NoteReadException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function readRaw(string $path): string
    {
        return $this->noteReader->read($path);
    }

    /**
     * @throws NoteNotFoundException
     * @throws NoteReadException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     * @throws DirectoryNotFoundException
     */
    public function read(string $path): array
    {
        $noteData = $this->noteReader->readWithMeta($path);
        $extension = $this->pathResolver->extensionOf($path);
        $isMarkdown = $this->pathResolver->isMarkdown($path);

        try {
            return [
                'markdown' => $noteData['content'],
                'content' => $noteData['content'],
                'html' => $isMarkdown
                    ? $this->noteRenderer->renderToHtml($noteData['content'])
                    : null,
                'extension' => $extension,
                'isMarkdown' => $isMarkdown,
                'tree' => $this->notesTree->getFullTree(),
                'sizeFormatted' => $this->fileSizeFormatter->format($noteData['sizeBytes']),
                'mtime' => $noteData['mtime'],
            ];
        } catch (CommonMarkException $e) {
            throw new \RuntimeException(message: $e->getMessage(), previous: $e);
        }
    }
}

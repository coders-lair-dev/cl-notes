<?php

namespace App\Domain\Note\Service;

use App\Domain\Common\Services\NameNormalizer;
use App\Domain\Common\Services\NameValidator;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\FileAlreadyExistsException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\VO\NotesDirVO;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class NoteCreator
{

    public function __construct(
        private DirectoryProvider $directoryProvider,
        private NameNormalizer $nameNormalizer,
        private NameValidator $nameValidator,
        private NotePathResolver $notePathResolver,
        private NotesDirVO $notesDir,
    ) {
    }

    /**
     * @param string $directoryPath Directory path relative to the notes root. The empty string denotes the root.
     * @param string $name Filename. Markdown is the default; specify .json to create a JSON note.
     *
     * @return string New file path relative to the notes root.
     * @throws FileAlreadyExistsException
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function createFile(string $directoryPath, string $name): string
    {
        $absoluteDir = $directoryPath === ''
            ? $this->notesDir->value()
            : $this->directoryProvider->resolveSafeDirectory($directoryPath);

        $name = $this->nameNormalizer->normalize($name);

        $this->nameValidator->validate($name);

        if (!$this->notePathResolver->hasSupportedExtension($name)) {
            $name .= '.md';
        }

        $absoluteTarget = $absoluteDir . DIRECTORY_SEPARATOR . $name;

        if (is_link($absoluteTarget) || file_exists($absoluteTarget)) {
            throw new FileAlreadyExistsException($name);
        }

        $initialContent = $this->getDefaultContentFor($name);

        if (file_put_contents($absoluteTarget, $initialContent) === false) {
            throw new \RuntimeException(sprintf('Failed to create file: %s', $name));
        }

        return $directoryPath === '' ? $name : $directoryPath . DIRECTORY_SEPARATOR . $name;
    }

    private function getDefaultContentFor(string $name): string
    {
        if ($this->notePathResolver->isJson($name)) {
            return '';
        }

        $title = pathinfo($name, PATHINFO_FILENAME);

        return sprintf("# %s\n\n", $title);
    }
}

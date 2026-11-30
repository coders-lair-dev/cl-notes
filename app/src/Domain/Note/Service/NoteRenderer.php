<?php

declare(strict_types=1);

namespace App\Domain\Note\Service;

use League\CommonMark\Exception\CommonMarkException;
use League\CommonMark\GithubFlavoredMarkdownConverter;

final readonly class NoteRenderer
{
    private GithubFlavoredMarkdownConverter $converter;

    public function __construct()
    {
        $this->converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * @throws CommonMarkException
     */
    public function renderToHtml(string $markdown): string
    {
        return (string)$this->converter->convert($markdown);
    }
}

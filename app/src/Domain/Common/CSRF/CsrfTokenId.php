<?php

namespace App\Domain\Common\CSRF;

final readonly class CsrfTokenId
{
    private const string NOTE_CREATE = 'note_create_';
    private const string NOTE_REPLACE = 'note_replace_';
    private const string NOTE_DELETE = 'note_delete_';
    private const string  NOTE_MOVE = 'note_move_';
    private const string  NOTE_RENAME = 'note_rename_';
    private const string DIRECTORY_CREATE = 'directory_create_';
    private const string DIRECTORY_RENAME = 'directory_rename_';
    private const string DIRECTORY_DELETE = 'directory_delete_';

    private function __construct(public string $value)
    {
    }

    public static function uiLocale(): self
    {
        return new self('ui_locale');
    }

    public static function directoryCreate(string $path): self
    {
        return new self(self::DIRECTORY_CREATE . $path);
    }

    public static function directoryRename(string $path): self
    {
        return new self(self::DIRECTORY_RENAME . $path);
    }

    public static function directoryDelete(string $path): self
    {
        return new self(self::DIRECTORY_DELETE . $path);
    }

    public static function noteCreate(string $path): self
    {
        return new self(self::NOTE_CREATE . $path);
    }

    public static function noteReplace(string $path): self
    {
        return new self(self::NOTE_REPLACE . $path);
    }

    public static function noteRename(string $path): self
    {
        return new self(self::NOTE_RENAME . $path);
    }

    public static function noteMove(string $path): self
    {
        return new self(self::NOTE_MOVE . $path);
    }

    public static function noteDelete(string $path): self
    {
        return new self(self::NOTE_DELETE . $path);
    }
}

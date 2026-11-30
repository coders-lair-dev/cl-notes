<?php

namespace App\Infrastructure\Delivery\Note\Http\ViewRaw\Dto;

final readonly class ViewRawNoteRequestDto
{
    public function __construct(public bool $download = false)
    {
    }
}

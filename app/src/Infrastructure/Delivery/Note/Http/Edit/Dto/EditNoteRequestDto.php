<?php

namespace App\Infrastructure\Delivery\Note\Http\Edit\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class EditNoteRequestDto
{
    public function __construct(
        #[SerializedName('_token')]
        public string $token = '',
        public string $content = ''
    ) {
    }
}

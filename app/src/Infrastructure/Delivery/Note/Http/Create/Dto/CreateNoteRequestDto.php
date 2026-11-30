<?php

namespace App\Infrastructure\Delivery\Note\Http\Create\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class CreateNoteRequestDto
{
    public function __construct(
        #[SerializedName('_token')]
        public string $token = '',
        public string $name = ''
    ) {
    }
}

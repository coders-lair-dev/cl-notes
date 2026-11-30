<?php

namespace App\Infrastructure\Delivery\Note\Http\Delete\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class DeleteNoteRequestDto
{
    public function __construct(
        #[SerializedName('_token')]
        public string $token = '',
        public string $confirmation = ''
    ) {
    }
}

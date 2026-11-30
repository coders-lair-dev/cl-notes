<?php

namespace App\Infrastructure\Delivery\Note\Http\Move\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class MoveNoteRequestDto
{
    public function __construct(
        #[SerializedName('_token')]
        public string $token = '',

        #[SerializedName('target_directory')]
        public string $targetDirectory = ''
    ) {
    }
}

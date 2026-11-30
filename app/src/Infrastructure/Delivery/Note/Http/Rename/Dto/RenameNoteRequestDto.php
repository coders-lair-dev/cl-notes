<?php

namespace App\Infrastructure\Delivery\Note\Http\Rename\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class RenameNoteRequestDto
{
    public function __construct(
        #[SerializedName('_token')]
        public string $token = '',

        #[SerializedName('new_name')]
        public string $newName = ''
    ) {
    }
}

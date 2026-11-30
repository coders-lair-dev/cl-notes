<?php

namespace App\Infrastructure\Delivery\Directory\Http\Rename\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class RenameDirectoryRequestDto
{
    public function __construct(
        #[SerializedName('_token')]
        public string $token = '',
        #[SerializedName('new_name')]
        public string $newName = '',
    ) {
    }
}

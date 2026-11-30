<?php

namespace App\Infrastructure\Delivery\Directory\Http\Create\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class CreateDirectoryRequestDto
{
    public function __construct(
        #[SerializedName('_token')]
        public string $token = '',
        public string $name = '',
    ) {
    }
}

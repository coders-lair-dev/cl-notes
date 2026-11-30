<?php

namespace App\Infrastructure\Delivery\Directory\Http\Delete\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class DeleteDirectoryRequestDto
{
    public function __construct(
        #[SerializedName('_token')]
        public string $token = '',
        public string $confirmation = '',
    ) {
    }
}

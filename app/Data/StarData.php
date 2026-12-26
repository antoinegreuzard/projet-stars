<?php

namespace App\Data;

use App\Enums\StarCategory;
use Illuminate\Http\UploadedFile;

final readonly class StarData
{
    public function __construct(
        public string $firstName,
        public string $name,
        public StarCategory $category,
        public ?string $description = null,
        public ?UploadedFile $image = null,
        public bool $removeImage = false,
        public ?string $descriptionFr = null,
        public bool $keepDescriptionFr = false,
    ) {}
}

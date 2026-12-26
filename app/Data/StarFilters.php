<?php

namespace App\Data;

use App\Enums\StarCategory;
use App\Enums\StarSort;
use App\Enums\StarStatus;

final readonly class StarFilters
{
    public function __construct(
        public ?string $search = null,
        public ?StarCategory $category = null,
        public ?StarStatus $status = null,
        public StarSort $sort = StarSort::Name,
        public int $perPage = 12,
    ) {}
}

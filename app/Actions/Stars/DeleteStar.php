<?php

namespace App\Actions\Stars;

use App\Models\Star;
use App\Support\StarImages;

class DeleteStar
{
    public function __construct(private readonly StarImages $images) {}

    public function __invoke(Star $star): void
    {
        $star->delete();

        $this->images->delete($star->image);
    }
}

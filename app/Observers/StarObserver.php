<?php

namespace App\Observers;

use App\Enums\StarStatus;
use App\Models\Star;
use App\Support\Sitemap;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class StarObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly Sitemap $sitemap) {}

    public function saved(Star $star): void
    {
        if ($star->status === StarStatus::Published || (! $star->wasRecentlyCreated && $star->wasChanged('status'))) {
            $this->sitemap->invalidate();
        }
    }

    public function deleted(Star $star): void
    {
        if ($star->status === StarStatus::Published) {
            $this->sitemap->invalidate();
        }
    }
}

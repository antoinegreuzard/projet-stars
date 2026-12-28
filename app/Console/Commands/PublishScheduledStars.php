<?php

namespace App\Console\Commands;

use App\Actions\Stars\PublishScheduledStar;
use App\Models\Star;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('stars:publish-scheduled')]
#[Description('Publish the profiles whose planned date has come')]
class PublishScheduledStars extends Command
{
    /**
     * One failure does not hold back the others. That profile is tried again at the next run.
     */
    public function handle(PublishScheduledStar $publish): int
    {
        $result = self::SUCCESS;

        foreach (Star::query()->scheduled()->where('scheduled_for', '<=', now())->orderBy('id')->get(['id']) as $star) {
            try {
                if ($publish($star)) {
                    $this->components->info("Profile {$star->id} is published.");
                }
            } catch (Throwable $exception) {
                report($exception);
                $this->components->error("Profile {$star->id} failed.");
                $result = self::FAILURE;
            }
        }

        return $result;
    }
}

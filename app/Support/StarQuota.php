<?php

namespace App\Support;

use App\Models\Star;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

final class StarQuota
{
    public function assertCanCreate(User $author, int $imageBytes): void
    {
        $this->lock();

        $totalProfiles = Star::query()->count();
        $authorProfiles = Star::query()->where('user_id', $author->id)->count();

        if ($totalProfiles >= config()->integer('stars.profile_limits.total')) {
            throw ValidationException::withMessages(['name' => __('Profile storage is full. Please try again later.')]);
        }

        if ($authorProfiles >= config()->integer('stars.profile_limits.per_user')) {
            throw ValidationException::withMessages(['name' => __('You have reached the profile limit.')]);
        }

        $this->assertImageCapacity(
            (int) Star::query()->sum('image_bytes'),
            $imageBytes,
            config()->integer('stars.image_limits.total_bytes'),
            __('Portrait storage is full. Please try again later.'),
        );
        $this->assertImageCapacity(
            (int) Star::query()->where('user_id', $author->id)->sum('image_bytes'),
            $imageBytes,
            config()->integer('stars.image_limits.per_user_bytes'),
            __('You have reached your portrait storage limit.'),
        );
    }

    public function assertCanReplaceImage(User $author, Star $star, int $imageBytes): void
    {
        $this->lock();

        $this->assertImageCapacity(
            (int) Star::query()->whereKeyNot($star->id)->sum('image_bytes'),
            $imageBytes,
            config()->integer('stars.image_limits.total_bytes'),
            __('Portrait storage is full. Please try again later.'),
        );
        $this->assertImageCapacity(
            (int) Star::query()->where('user_id', $author->id)->whereKeyNot($star->id)->sum('image_bytes'),
            $imageBytes,
            config()->integer('stars.image_limits.per_user_bytes'),
            __('You have reached your portrait storage limit.'),
        );
    }

    /**
     * The global lock makes the aggregate reads and the following history insert one reservation.
     *
     * @param  int|null  $ownerId  Profiles whose author deleted their account share one allowance
     */
    public function canStoreHistory(?int $ownerId, int $newBytes): bool
    {
        $this->lock();

        $totalBytes = (int) DB::table('star_activities')->where('field_changes_bytes', '>', 0)->sum('field_changes_bytes');
        if (! $this->hasCapacity($totalBytes, $newBytes, config()->integer('stars.history_limits.total_bytes'))) {
            return false;
        }

        $ownerBytes = (int) DB::table('star_activities')
            ->join('stars', 'stars.id', '=', 'star_activities.star_id')
            ->where('star_activities.field_changes_bytes', '>', 0)
            ->where('stars.user_id', $ownerId)
            ->sum('star_activities.field_changes_bytes');

        return $this->hasCapacity($ownerBytes, $newBytes, config()->integer('stars.history_limits.per_user_bytes'));
    }

    /**
     * Uploads wait for each other here. Take this lock before any plain read of the transaction: MySQL would
     * otherwise keep counting from a snapshot older than the upload it waited for.
     */
    public function lock(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Star quotas must be checked in the persistence transaction.');
        }

        $lock = DB::table('star_quota_locks')
            ->where('name', 'storage')
            ->lockForUpdate()
            ->first();

        if ($lock === null) {
            throw new LogicException('The star storage quota lock is missing.');
        }
    }

    private function assertImageCapacity(int $usedBytes, int $newBytes, int $limitBytes, string $message): void
    {
        if (! $this->hasCapacity($usedBytes, $newBytes, $limitBytes)) {
            throw ValidationException::withMessages(['image' => $message]);
        }
    }

    private function hasCapacity(int $usedBytes, int $newBytes, int $limitBytes): bool
    {
        return $newBytes === 0 || ($newBytes <= $limitBytes && $usedBytes <= $limitBytes - $newBytes);
    }
}

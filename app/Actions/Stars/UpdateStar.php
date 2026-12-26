<?php

namespace App\Actions\Stars;

use App\Data\StarData;
use App\Enums\ActivityType;
use App\Models\Star;
use App\Models\User;
use App\Support\StarImages;
use App\Support\StarQuota;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

class UpdateStar
{
    public function __construct(
        private readonly StarImages $images,
        private readonly StarQuota $quota,
    ) {}

    /**
     * The row is locked before the check: another request may have changed the status since it was loaded.
     *
     * @throws AuthorizationException
     */
    public function __invoke(User $user, Star $star, StarData $data): Star
    {
        $imageBytes = $data->image !== null ? $this->images->bytes($data->image) : null;
        $storedImage = null;

        try {
            [$star, $previousImage] = DB::transaction(function () use (
                $user,
                $star,
                $data,
                $imageBytes,
                &$storedImage,
            ): array {
                if ($data->image !== null) {
                    $this->quota->lock();
                }

                $star = Star::query()->lockForUpdate()->findOrFail($star->id);
                Gate::forUser($user)->authorize('update', $star);
                $previousImage = $star->image;

                if ($data->image !== null) {
                    $owner = $star->user_id === null || $star->user_id === $user->id
                        ? $user
                        : User::query()->findOrFail($star->user_id);
                    $this->quota->assertCanReplaceImage($owner, $star, $imageBytes ?? 0);
                    $storedImage = $this->images->store($data->image);
                }

                $star->fill([
                    'first_name' => $data->firstName,
                    'name' => $data->name,
                    'category' => $data->category,
                    'description' => $data->description,
                    'description_fr' => $data->keepDescriptionFr ? $star->description_fr : $data->descriptionFr,
                    'image' => match (true) {
                        $data->image !== null => $storedImage,
                        $data->removeImage => null,
                        default => $previousImage,
                    },
                ]);
                $star->image_bytes = match (true) {
                    $data->image !== null => $imageBytes ?? 0,
                    $data->removeImage => 0,
                    default => $star->image_bytes,
                };

                if ($star->isDirty()) {
                    $fields = implode(', ', array_diff(array_keys($star->getDirty()), ['image_bytes']));
                    $star->save();
                    $star->activities()->create([
                        'user_id' => $user->id,
                        'type' => ActivityType::Updated,
                        'details' => ['fields' => $fields],
                    ]);
                }

                return [$star, $previousImage];
            });
        } catch (Throwable $exception) {
            $this->images->delete($storedImage);

            throw $exception;
        }

        if ($star->image !== $previousImage) {
            $this->images->delete($previousImage);
        }

        return $star;
    }
}

<?php

namespace App\Actions\Stars;

use App\Data\StarData;
use App\Enums\ActivityType;
use App\Models\Star;
use App\Models\User;
use App\Support\StarImages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateStar
{
    public function __construct(private readonly StarImages $images) {}

    /**
     * The row is locked before the check: another request may have changed the status since it was loaded.
     *
     * @throws AuthorizationException
     */
    public function __invoke(User $user, Star $star, StarData $data): Star
    {
        [$star, $previousImage] = DB::transaction(function () use ($user, $star, $data): array {
            $star = Star::query()->lockForUpdate()->findOrFail($star->id);
            Gate::forUser($user)->authorize('update', $star);
            $previousImage = $star->image;

            $star->fill([
                'first_name' => $data->firstName,
                'name' => $data->name,
                'category' => $data->category,
                'description' => $data->description,
                'description_fr' => $data->keepDescriptionFr ? $star->description_fr : $data->descriptionFr,
                'image' => match (true) {
                    $data->image !== null => $this->images->store($data->image),
                    $data->removeImage => null,
                    default => $previousImage,
                },
            ]);

            if ($star->isDirty()) {
                $fields = implode(', ', array_keys($star->getDirty()));
                $star->save();
                $star->activities()->create([
                    'user_id' => $user->id,
                    'type' => ActivityType::Updated,
                    'details' => ['fields' => $fields],
                ]);
            }

            return [$star, $previousImage];
        });

        if ($star->image !== $previousImage) {
            $this->images->delete($previousImage);
        }

        return $star;
    }
}

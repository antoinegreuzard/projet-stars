<?php

namespace App\Actions\Stars;

use App\Data\StarData;
use App\Enums\ActivityType;
use App\Models\Star;
use App\Models\User;
use App\Support\StarImages;
use Illuminate\Support\Facades\DB;

class UpdateStar
{
    public function __construct(private readonly StarImages $images) {}

    public function __invoke(User $user, Star $star, StarData $data): Star
    {
        $previousImage = $star->image;

        $star->fill([
            'first_name' => $data->firstName,
            'name' => $data->name,
            'category' => $data->category,
            'description' => $data->description,
            'image' => match (true) {
                $data->image !== null => $this->images->store($data->image),
                $data->removeImage => null,
                default => $previousImage,
            },
        ]);

        if ($star->isClean()) {
            return $star;
        }

        $fields = implode(', ', array_keys($star->getDirty()));

        DB::transaction(function () use ($star, $user, $fields): void {
            $star->save();
            $star->activities()->create([
                'user_id' => $user->id,
                'type' => ActivityType::Updated,
                'details' => ['fields' => $fields],
            ]);
        });

        if ($star->image !== $previousImage) {
            $this->images->delete($previousImage);
        }

        return $star;
    }
}

<?php

namespace App\Actions\Stars;

use App\Data\FieldChange;
use App\Data\StarData;
use App\Enums\ActivityType;
use App\Enums\StarCategory;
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
    /** The texts of older edits are deleted, so that repeated changes cannot fill the disk. */
    private const int EDITS_WITH_TEXTS = 50;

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
                    'description' => $this->ignoreLineEndings($star->description, $data->description),
                    'description_fr' => $data->keepDescriptionFr
                        ? $star->description_fr
                        : $this->ignoreLineEndings($star->description_fr, $data->descriptionFr),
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
                    $details = $this->details($star);
                    $texts = $this->changedTexts($star);
                    $star->save();
                    $star->activities()->create([
                        'user_id' => $user->id,
                        'type' => ActivityType::Updated,
                        'details' => $details,
                        'field_changes' => $texts === [] ? null : $texts,
                    ]);
                    $this->deleteOldTexts($star);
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

    /**
     * Browsers send other line endings when the form has a file. Alone, they are not a change.
     */
    private function ignoreLineEndings(?string $stored, ?string $new): ?string
    {
        return str_replace("\r\n", "\n", $stored ?? '') === str_replace("\r\n", "\n", $new ?? '') ? $stored : $new;
    }

    /**
     * The names of the fields that are about to change, and what happens to the portrait.
     *
     * @return array<string, string>
     */
    private function details(Star $star): array
    {
        $details = ['fields' => implode(', ', array_diff(array_keys($star->getDirty()), ['image_bytes']))];

        if ($star->isDirty('image')) {
            $details['portrait'] = match (null) {
                $star->getOriginal('image') => 'added',
                $star->image => 'removed',
                default => 'replaced',
            };
        }

        return $details;
    }

    /**
     * @return list<FieldChange>
     */
    private function changedTexts(Star $star): array
    {
        $changes = [];

        foreach (['first_name', 'name', 'category', 'description', 'description_fr'] as $field) {
            if ($star->isDirty($field)) {
                $changes[] = new FieldChange($field, $this->text($star->getOriginal($field)), $this->text($star->getAttribute($field)));
            }
        }

        return $changes;
    }

    private function text(mixed $value): ?string
    {
        return match (true) {
            $value instanceof StarCategory => $value->value,
            is_string($value) && $value !== '' => $value,
            default => null,
        };
    }

    /**
     * Each edit pushes one other out of the last ones. The row of the profile is locked, so none is missed.
     */
    private function deleteOldTexts(Star $star): void
    {
        $edit = $star->activities()
            ->withoutTexts()
            ->where('type', ActivityType::Updated)
            ->latest('id')
            ->offset(self::EDITS_WITH_TEXTS)
            ->first();

        if ($edit?->has_texts) {
            $edit->update(['details' => [...$edit->details, 'values' => 'deleted'], 'field_changes' => null]);
        }
    }
}

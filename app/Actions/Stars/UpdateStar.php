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
                // History and portrait aggregate checks share this lock. Always take it before the profile row.
                $this->quota->lock();

                $star = Star::query()->lockForUpdate()->findOrFail($star->id);
                Gate::forUser($user)->authorize('update', $star);
                $previousImage = $star->image;
                $ownerId = $star->user_id ?? $user->id;

                if ($data->image !== null) {
                    $owner = $ownerId === $user->id
                        ? $user
                        : User::query()->findOrFail($ownerId);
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
                    $this->deleteOldTexts($star);
                    $textBytes = $texts === [] ? 0 : $this->textBytes($texts);
                    $keepTexts = $texts !== [] && $this->quota->canStoreHistory($ownerId, $textBytes);
                    if ($texts !== [] && ! $keepTexts) {
                        $details['values'] = 'limit';
                    }
                    $star->save();
                    $star->activities()->create([
                        'user_id' => $user->id,
                        'type' => ActivityType::Updated,
                        'details' => $details,
                        'field_changes' => $keepTexts ? $texts : null,
                        'field_changes_bytes' => $keepTexts ? $textBytes : 0,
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
     * @param  list<FieldChange>  $texts
     */
    private function textBytes(array $texts): int
    {
        return strlen(json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /**
     * Make room before quota accounting. The new edit then becomes the first of the last 50.
     */
    private function deleteOldTexts(Star $star): void
    {
        $edit = $star->activities()
            ->withoutTexts()
            ->where('type', ActivityType::Updated)
            ->latest('id')
            ->offset(self::EDITS_WITH_TEXTS - 1)
            ->first();

        if ($edit?->has_texts) {
            $edit->update([
                'details' => [...$edit->details, 'values' => 'deleted'],
                'field_changes' => null,
                'field_changes_bytes' => 0,
            ]);
        }
    }
}

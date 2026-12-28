<?php

namespace App\Actions\Stars;

use App\Data\StarData;
use App\Enums\ActivityType;
use App\Models\Star;
use App\Models\User;
use App\Support\StarImages;
use App\Support\StarQuota;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class CreateStar
{
    /** The dashboard already uses these addresses. */
    private const array RESERVED_SLUGS = ['create'];

    public function __construct(
        private readonly StarImages $images,
        private readonly StarQuota $quota,
    ) {}

    public function __invoke(User $author, StarData $data): Star
    {
        $imageBytes = $data->image !== null ? $this->images->bytes($data->image) : 0;

        // Another request may take the same slug before this one is saved: try again with a new one.
        return retry(
            3,
            fn (): Star => $this->create($author, $data, $imageBytes),
            when: fn (Throwable $e): bool => $e instanceof UniqueConstraintViolationException,
        );
    }

    private function create(User $author, StarData $data, int $imageBytes): Star
    {
        $storedImage = null;

        try {
            return DB::transaction(function () use ($author, $data, $imageBytes, &$storedImage): Star {
                $this->quota->assertCanCreate($author, $imageBytes);
                $storedImage = $data->image !== null ? $this->images->store($data->image) : null;

                $star = new Star([
                    'first_name' => $data->firstName,
                    'name' => $data->name,
                    'category' => $data->category,
                    'description' => $data->description,
                    'description_fr' => $data->descriptionFr,
                    'image' => $storedImage,
                ]);
                $star->image_bytes = $imageBytes;
                $star->author()->associate($author);
                $star->slug = $this->uniqueSlug($star->full_name);
                $star->save();
                $star->activities()->create([
                    'user_id' => $author->id,
                    'type' => ActivityType::Created,
                    'details' => [],
                ]);

                return $star;
            });
        } catch (Throwable $exception) {
            $this->images->delete($storedImage);

            throw $exception;
        }
    }

    /**
     * The slug never changes afterwards, so that public links keep working.
     * It is cut to leave room for the suffix in a 255-character column.
     */
    private function uniqueSlug(string $fullName): string
    {
        $slug = Str::limit(Str::slug($fullName), 240, '') ?: 'star';

        return in_array($slug, self::RESERVED_SLUGS, true) || Star::query()->where('slug', $slug)->exists()
            ? $slug.'-'.Str::lower(Str::random(6))
            : $slug;
    }
}

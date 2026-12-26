<?php

namespace App\Actions\Stars;

use App\Data\StarData;
use App\Enums\ActivityType;
use App\Models\Star;
use App\Models\User;
use App\Support\StarImages;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class CreateStar
{
    public function __construct(private readonly StarImages $images) {}

    public function __invoke(User $author, StarData $data): Star
    {
        $star = new Star([
            'first_name' => $data->firstName,
            'name' => $data->name,
            'category' => $data->category,
            'description' => $data->description,
            'description_fr' => $data->descriptionFr,
            'image' => $data->image ? $this->images->store($data->image) : null,
        ]);
        $star->author()->associate($author);

        // Another request may take the same slug before this one is saved: try again with a new one.
        retry(3, fn () => DB::transaction(function () use ($star, $author): void {
            $star->slug = $this->uniqueSlug($star->full_name);
            $star->save();
            $star->activities()->create([
                'user_id' => $author->id,
                'type' => ActivityType::Created,
                'details' => [],
            ]);
        }), when: fn (Throwable $e): bool => $e instanceof UniqueConstraintViolationException);

        return $star;
    }

    /**
     * The slug never changes afterwards, so that public links keep working.
     * It is cut to leave room for the suffix in a 255-character column.
     */
    private function uniqueSlug(string $fullName): string
    {
        $slug = Str::limit(Str::slug($fullName), 240, '') ?: 'star';

        return Star::query()->where('slug', $slug)->exists()
            ? $slug.'-'.Str::lower(Str::random(6))
            : $slug;
    }
}

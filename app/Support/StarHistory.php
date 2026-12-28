<?php

namespace App\Support;

use App\Http\Resources\StarActivityResource;
use App\Models\Star;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The history of a profile, the most recent entries first.
 */
final class StarHistory
{
    private const int PER_PAGE = 20;

    /**
     * Starts from an entry rather than a page number: an entry added in the meantime neither hides nor repeats another.
     *
     * @return array{entries: AnonymousResourceCollection, hasOlder: bool}
     */
    public function page(Star $star, ?int $before = null): array
    {
        $entries = $star->activities()
            ->withoutTexts()
            ->with('user')
            ->when($before !== null, fn ($query) => $query->where('id', '<', $before))
            ->latest('id')
            ->limit(self::PER_PAGE + 1)
            ->get();

        return [
            'entries' => StarActivityResource::collection($entries->take(self::PER_PAGE)),
            'hasOlder' => $entries->count() > self::PER_PAGE,
        ];
    }
}

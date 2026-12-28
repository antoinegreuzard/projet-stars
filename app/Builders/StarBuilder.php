<?php

namespace App\Builders;

use App\Data\StarFilters;
use App\Enums\StarSort;
use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<Star>
 */
class StarBuilder extends Builder
{
    public function published(): self
    {
        return $this->where('status', StarStatus::Published);
    }

    /**
     * With a planned publication, the nearest first.
     */
    public function scheduled(): self
    {
        return $this->whereNotNull('scheduled_for')->orderBy('scheduled_for');
    }

    /**
     * Editors manage every profile, contributors only their own.
     */
    public function manageableBy(User $user): self
    {
        return $user->isEditor() ? $this : $this->whereBelongsTo($user, 'author');
    }

    public function filter(StarFilters $filters): self
    {
        if ($filters->search !== null) {
            $this->search($filters->search);
        }

        if ($filters->category !== null) {
            $this->where('category', $filters->category);
        }

        if ($filters->status !== null) {
            $this->where('status', $filters->status);
        }

        return match ($filters->sort) {
            StarSort::Name => $this->orderBy('name')->orderBy('first_name')->orderBy('id'),
            // The date that visitors see. A draft, on the dashboard, only has the date of its creation.
            StarSort::Newest => $this->orderByRaw('coalesce(published_at, created_at) desc')->orderByDesc('id'),
        };
    }

    /**
     * Every word must match the first name or the last name, in any order. Accents and capitals do not count.
     */
    public function search(string $search): self
    {
        foreach (preg_split('/\s+/u', SearchText::normalize($search), flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            // What the visitor types is text: "%" and "_" are not wildcards.
            $this->whereRaw("search_name like ? escape '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%']);
        }

        return $this;
    }
}

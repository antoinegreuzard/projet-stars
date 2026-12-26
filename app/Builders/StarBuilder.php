<?php

namespace App\Builders;

use App\Data\StarFilters;
use App\Enums\StarSort;
use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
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
            StarSort::Newest => $this->latest()->orderByDesc('id'),
        };
    }

    /**
     * Every word must match the first name or the last name, in any order.
     */
    public function search(string $search): self
    {
        foreach (preg_split('/\s+/', trim($search), flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $this->where(fn (Builder $query) => $query
                ->whereLike('name', "%{$word}%")
                ->orWhereLike('first_name', "%{$word}%"));
        }

        return $this;
    }
}

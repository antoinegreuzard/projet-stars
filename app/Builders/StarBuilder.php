<?php

namespace App\Builders;

use App\Data\StarFilters;
use App\Enums\StarSort;
use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use App\Support\SearchTerm;
use App\Support\SearchTerms;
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
     * Every word must match the name or a biography, in any order. The profiles whose name matches them all come first.
     */
    public function search(string $search): self
    {
        $terms = SearchTerms::from($search);
        $inName = "search_name like ? escape '!'";

        if (! $terms->includeBiographies) {
            foreach ($terms->all as $term) {
                $this->whereRaw($inName, [$term->namePattern()]);
            }

            return $this;
        }

        foreach ($terms->all as $term) {
            // In parentheses: the "or" must not let through the profiles that the rest of the query hides.
            $this->whereRaw("({$inName} or search_text like ?)", [$term->namePattern(), $term->biographyPattern()]);
        }

        return $this->orderByRaw(
            'case when '.implode(' and ', array_fill(0, count($terms->all), $inName)).' then 0 else 1 end',
            array_map(fn (SearchTerm $term): string => $term->namePattern(), $terms->all),
        );
    }
}

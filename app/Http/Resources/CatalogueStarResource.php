<?php

namespace App\Http\Resources;

use App\Models\Star;
use App\Support\SearchPassage;
use App\Support\SearchTerms;
use Illuminate\Http\Request;

/**
 * A result of the catalogue, with what explains it. The API does not have these passages.
 */
class CatalogueStarResource extends StarResource
{
    public function __construct(Star $star, private readonly SearchTerms $terms)
    {
        parent::__construct($star);
    }

    public function toArray(Request $request): array
    {
        return [...parent::toArray($request), 'passages' => SearchPassage::all($this->resource, $this->terms)];
    }
}

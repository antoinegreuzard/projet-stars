<?php

namespace App\Http\Controllers;

use App\Enums\StarCategory;
use App\Enums\StarStatus;
use App\Http\Requests\Stars\ListStarsRequest;
use App\Http\Resources\CatalogueStarResource;
use App\Http\Resources\StarResource;
use App\Models\Star;
use App\Support\SearchTerms;
use App\Support\StructuredData;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CatalogueController extends Controller
{
    public function index(ListStarsRequest $request): Response
    {
        $filters = $request->toFilters();
        $terms = SearchTerms::from($filters->search);

        return Inertia::render('Stars/Index', [
            'stars' => CatalogueStarResource::collection(
                Star::query()
                    ->published()
                    ->filter($filters)
                    ->paginate($filters->perPage)
                    ->withQueryString()
                    ->through(fn (Star $star): CatalogueStarResource => new CatalogueStarResource($star, $terms))
            ),
            'filters' => [
                'search' => $filters->search ?? '',
                'category' => $filters->category,
                'sort' => $filters->sort,
            ],
            'categories' => StarCategory::cases(),
        ]);
    }

    public function show(Star $star, StructuredData $structuredData): Response
    {
        Gate::authorize('view', $star);

        return Inertia::render('Stars/Show', [
            'star' => new StarResource($star),
            'related' => StarResource::collection(
                Star::query()
                    ->published()
                    ->where('category', $star->category)
                    ->whereKeyNot($star->id)
                    ->latest('published_at')
                    ->latest('id')
                    ->limit(4)
                    ->get()
            ),
            // Search engines cannot open the others.
            'structuredData' => $star->status === StarStatus::Published ? $structuredData->profile($star) : null,
        ]);
    }
}

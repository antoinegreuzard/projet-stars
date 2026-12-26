<?php

namespace App\Http\Controllers;

use App\Enums\StarCategory;
use App\Http\Requests\Stars\ListStarsRequest;
use App\Http\Resources\StarResource;
use App\Models\Star;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CatalogueController extends Controller
{
    public function index(ListStarsRequest $request): Response
    {
        $filters = $request->toFilters();

        return Inertia::render('Stars/Index', [
            'stars' => StarResource::collection(
                Star::query()->published()->filter($filters)->paginate($filters->perPage)->withQueryString()
            ),
            'filters' => [
                'search' => $filters->search ?? '',
                'category' => $filters->category,
                'sort' => $filters->sort,
            ],
            'categories' => StarCategory::options(),
        ]);
    }

    public function show(Star $star): Response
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
                    ->limit(4)
                    ->get()
            ),
        ]);
    }
}

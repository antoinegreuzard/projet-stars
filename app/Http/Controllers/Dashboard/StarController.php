<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Stars\CreateStar;
use App\Actions\Stars\DeleteStar;
use App\Actions\Stars\UpdateStar;
use App\Builders\StarBuilder;
use App\Enums\ActivityType;
use App\Enums\StarCategory;
use App\Enums\StarStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stars\ListDashboardStarsRequest;
use App\Http\Requests\Stars\SaveStarRequest;
use App\Http\Resources\DashboardStarResource;
use App\Http\Resources\StarActivityResource;
use App\Models\Star;
use App\Models\User;
use App\Support\StarHistory;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StarController extends Controller
{
    public function index(ListDashboardStarsRequest $request, #[CurrentUser] User $user): Response
    {
        $filters = $request->toFilters();
        $counts = Star::query()
            ->manageableBy($user)
            ->toBase()
            ->selectRaw('status, count(*) as total, count(scheduled_for) as scheduled')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return Inertia::render('Dashboard/Index', [
            'stars' => DashboardStarResource::collection(
                Star::query()
                    ->manageableBy($user)
                    ->when($request->onlyScheduled(), fn (StarBuilder $query) => $query->scheduled())
                    ->filter($filters)
                    ->paginate($filters->perPage)
                    ->withQueryString()
            ),
            'filters' => [
                'search' => $filters->search ?? '',
                'status' => $filters->status,
                'scheduled' => $request->onlyScheduled(),
            ],
            'counts' => array_map(
                fn (StarStatus $status): array => ['status' => $status, 'total' => $counts->get($status->value)->total ?? 0],
                StarStatus::cases(),
            ),
            'scheduledCount' => $counts->get(StarStatus::InReview->value)->scheduled ?? 0,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Star::class);

        return Inertia::render('Dashboard/Edit', [
            'star' => null,
            'categories' => StarCategory::cases(),
            'activities' => [],
            'hasOlderActivities' => false,
            'returned' => null,
            'can' => ['update' => true, 'delete' => false, 'transitions' => []],
        ]);
    }

    public function store(SaveStarRequest $request, #[CurrentUser] User $user, CreateStar $create): RedirectResponse
    {
        Gate::authorize('create', Star::class);

        $star = $create($user, $request->toData());

        return to_route('dashboard.stars.edit', $star)->with('success', __('Draft saved.'));
    }

    public function edit(Star $star, #[CurrentUser] User $user, StarHistory $history): Response
    {
        Gate::authorize('manage', $star);
        $lastChange = $star->status === StarStatus::Draft
            ? $star->activities()->withoutTexts()->with('user')->where('type', ActivityType::StatusChanged)->latest('id')->first()
            : null;
        ['entries' => $activities, 'hasOlder' => $hasOlder] = $history->page($star);

        return Inertia::render('Dashboard/Edit', [
            'star' => new DashboardStarResource($star),
            'categories' => StarCategory::cases(),
            'activities' => $activities,
            'hasOlderActivities' => $hasOlder,
            'returned' => isset($lastChange->details['comment']) ? new StarActivityResource($lastChange) : null,
            'can' => [
                'update' => $user->can('update', $star),
                'delete' => $user->can('delete', $star),
                'transitions' => array_values(array_filter(
                    StarStatus::cases(),
                    fn (StarStatus $target): bool => $star->status->canBecome($target)
                        && $user->can('changeStatus', [$star, $target]),
                )),
            ],
        ]);
    }

    public function update(
        SaveStarRequest $request,
        Star $star,
        #[CurrentUser] User $user,
        UpdateStar $update,
    ): RedirectResponse {
        $update($user, $star, $request->toData());

        return to_route('dashboard.stars.edit', $star)->with('success', __('Changes saved.'));
    }

    public function destroy(Star $star, #[CurrentUser] User $user, DeleteStar $delete): RedirectResponse
    {
        $delete($user, $star);

        return to_route('dashboard')->with('success', __(':name deleted.', ['name' => $star->full_name]));
    }
}

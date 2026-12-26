<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Stars\ChangeStarStatus;
use App\Enums\StarStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stars\ChangeStarStatusRequest;
use App\Models\Star;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class StarStatusController extends Controller
{
    public function __invoke(
        ChangeStarStatusRequest $request,
        Star $star,
        #[CurrentUser] User $user,
        ChangeStarStatus $changeStatus,
    ): RedirectResponse {
        Gate::authorize('changeStatus', [$star, $request->status()]);

        $changeStatus($user, $star, $request->status());

        return to_route('dashboard.stars.edit', $star)->with('success', match ($star->status) {
            StarStatus::Published => 'Published.',
            StarStatus::InReview => 'Sent for review.',
            StarStatus::Draft => 'Moved back to drafts.',
        });
    }
}

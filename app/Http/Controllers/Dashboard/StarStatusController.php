<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Stars\ChangeStarStatus;
use App\Enums\StarStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stars\ChangeDashboardStarStatusRequest;
use App\Models\Star;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class StarStatusController extends Controller
{
    public function __invoke(
        ChangeDashboardStarStatusRequest $request,
        Star $star,
        #[CurrentUser] User $user,
        ChangeStarStatus $changeStatus,
    ): RedirectResponse {
        $star = $changeStatus($user, $star, $request->status(), $request->comment(), $request->seen());

        return to_route('dashboard.stars.edit', $star)->with('success', match ($star->status) {
            StarStatus::Published => __('Published.'),
            StarStatus::InReview => __('Sent for review.'),
            StarStatus::Draft => __('Moved back to drafts.'),
        });
    }
}

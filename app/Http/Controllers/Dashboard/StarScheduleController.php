<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Stars\CancelStarSchedule;
use App\Actions\Stars\ScheduleStar;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stars\ScheduleStarRequest;
use App\Models\Star;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class StarScheduleController extends Controller
{
    public function update(ScheduleStarRequest $request, Star $star, #[CurrentUser] User $user, ScheduleStar $schedule): RedirectResponse
    {
        $schedule($user, $star, $request->scheduledFor(), $request->seen());

        return to_route('dashboard.stars.edit', $star)->with('success', __('Publication scheduled.'));
    }

    public function destroy(Star $star, #[CurrentUser] User $user, CancelStarSchedule $cancel): RedirectResponse
    {
        $response = to_route('dashboard.stars.edit', $star);

        return $cancel($user, $star)
            ? $response->with('success', __('Scheduled publication cancelled.'))
            : $response->withErrors(['status' => __('No publication is scheduled any more.')]);
    }
}

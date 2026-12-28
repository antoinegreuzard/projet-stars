<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Rules\CurrentPassword;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(#[CurrentUser] User $user): Response
    {
        return Inertia::render('Profile/Edit', [
            'user' => $user->only(['id', 'name', 'email', 'email_verified_at', 'role']),
            // The accounts of the demo are shared: visitors must not see the devices of each other.
            'tokens' => config()->boolean('demo.enabled') ? [] : $user->tokens()
                ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest()
                ->latest('id')
                ->get(['id', 'name', 'last_used_at', 'expires_at', 'created_at']),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            // A typing error in the new address must not lock its owner out.
            $user->activated_at ??= $user->email_verified_at;
            $user->email_verified_at = null;
        }

        $user->save();

        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        return Redirect::route('profile.edit')->with('success', __('Details saved.'));
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $request->validate([
            'password' => ['required', new CurrentPassword($user)],
        ]);

        Auth::logout();

        DB::transaction(fn () => $user->delete());

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

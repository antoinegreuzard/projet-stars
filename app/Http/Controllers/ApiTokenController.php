<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class ApiTokenController extends Controller
{
    /**
     * Revoke a token without having it, when a device is lost for example. The password is not asked: this only takes
     * an access away.
     */
    public function destroy(#[CurrentUser] User $user, string $token): RedirectResponse
    {
        // Among their own only: the token of someone else gets the same answer as one that does not exist.
        // They are loaded first: a number too long for the database must not cause an error.
        $user->tokens()->get()->findOrFail($token)->delete();

        return to_route('profile.edit')->with('success', __('Token revoked.'));
    }
}

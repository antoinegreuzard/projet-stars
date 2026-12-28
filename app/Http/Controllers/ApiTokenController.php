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
        $user->tokens()->whereKey($this->tokenId($token))->firstOrFail()->delete();

        return to_route('profile.edit')->with('success', __('Token revoked.'));
    }

    /**
     * Reject an identifier that cannot fit in the application's integer type before it reaches the database.
     */
    private function tokenId(string $token): int
    {
        if (! ctype_digit($token)) {
            abort(404);
        }

        $normalized = ltrim($token, '0');
        $maximum = (string) PHP_INT_MAX;

        if ($normalized === ''
            || strlen($normalized) > strlen($maximum)
            || (strlen($normalized) === strlen($maximum) && strcmp($normalized, $maximum) > 0)) {
            abort(404);
        }

        return (int) $normalized;
    }
}

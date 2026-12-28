<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\CurrentPassword;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', new CurrentPassword($user)],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        DB::transaction(function () use ($request, $user): void {
            $user->update([
                'password' => $request->string('password')->toString(),
            ]);

            $user->tokens()->delete();
        });

        return back()->with('success', __('Password saved.'));
    }
}

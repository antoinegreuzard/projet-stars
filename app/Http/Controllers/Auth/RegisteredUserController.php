<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

use function Illuminate\Support\defer;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $name = $request->string('name')->toString();
        $email = $request->string('email')->toString();
        $password = Hash::make($request->string('password')->toString());
        $locale = app()->getLocale();

        defer(static function () use ($name, $email, $password, $locale): void {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => $password, 'locale' => $locale]
            );

            if ($user->wasRecentlyCreated) {
                event(new Registered($user));
            } elseif (! $user->hasVerifiedEmail()) {
                $user->sendEmailVerificationNotification();
            }
        });

        return redirect(route('login', absolute: false))
            ->with('status', __('If the details can be used, check the submitted email for the next step.'));
    }
}

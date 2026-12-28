<?php

namespace Tests;

use App\Models\User;
use App\Support\TwoFactorSession;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PragmaRX\Google2FA\Google2FA;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Someone who signed in with their code, if their account needs one.
     */
    public function be(Authenticatable $user, $guard = null): static
    {
        if ($user instanceof User && $user->hasTwoFactor()) {
            $this->withSession([TwoFactorSession::PASSED => $user->two_factor_confirmed_at?->getTimestamp()]);
        }

        return parent::be($user, $guard);
    }

    /**
     * What the authenticator app shows, now or some steps of 30 seconds away.
     */
    protected function appCode(string $key = UserFactory::TWO_FACTOR_KEY, int $steps = 0): string
    {
        return (new Google2FA)->oathTotp($key, intdiv(now()->getTimestamp(), 30) + $steps);
    }
}

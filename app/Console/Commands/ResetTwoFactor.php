<?php

namespace App\Console\Commands;

use App\Actions\Accounts\ResetTwoFactor as ResetTwoFactorAction;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:reset-two-factor {email}')]
#[Description('Turn off the two-factor authentication of a user and have them choose a new password')]
class ResetTwoFactor extends Command
{
    public function handle(ResetTwoFactorAction $reset): int
    {
        $user = User::query()->firstWhere('email', $this->argument('email'));

        if ($user === null) {
            $this->components->error('No user has this email.');

            return self::FAILURE;
        }

        $reset($user);

        $this->components->info("{$user->email} is signed out everywhere and receives a link to choose a new password.");

        return self::SUCCESS;
    }
}

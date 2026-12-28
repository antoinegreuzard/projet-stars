<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:role {email} {role : contributor or editor}')]
#[Description('Change the role of a user')]
class SetUserRole extends Command
{
    public function handle(): int
    {
        $role = UserRole::tryFrom((string) $this->argument('role'));
        $user = User::query()->firstWhere('email', $this->argument('email'));

        if ($role === null || $user === null) {
            $this->components->error($role === null ? 'Unknown role.' : 'No user has this email.');

            return self::FAILURE;
        }

        if ($role === UserRole::Editor && ! $user->canUseEditorRole()) {
            $this->components->error("{$user->email} must turn on two-factor authentication on their account page first.");

            return self::FAILURE;
        }

        $user->role = $role;
        $user->save();

        $this->components->info("{$user->email} is now {$role->value}.");

        return self::SUCCESS;
    }
}

<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\RecoveryCodes;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public const string TWO_FACTOR_KEY = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public const string RECOVERY_CODE = 'aaaa-bbbb-cccc-dddd';

    public function withTwoFactor(): static
    {
        return $this->state(fn (): array => [
            'two_factor_secret' => self::TWO_FACTOR_KEY,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [RecoveryCodes::hash(self::RECOVERY_CODE)],
        ]);
    }

    /**
     * With two-factor authentication, without which the role gives no rights.
     */
    public function editor(): static
    {
        return $this->withTwoFactor()->state(['role' => UserRole::Editor]);
    }

    public function withoutTwoFactor(): static
    {
        return $this->afterMaking(fn (User $user) => $user->clearTwoFactor());
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}

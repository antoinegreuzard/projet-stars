<?php

namespace Database\Factories;

use App\Enums\StarCategory;
use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Star>
 */
class StarFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $name = fake()->lastName();

        return [
            'user_id' => User::factory(),
            'first_name' => $firstName,
            'name' => $name,
            'slug' => Str::slug("{$firstName} {$name}").'-'.Str::lower(Str::random(6)),
            'category' => fake()->randomElement(StarCategory::cases()),
            'description' => fake()->paragraph(),
            'image' => null,
            'status' => StarStatus::Draft,
        ];
    }

    public function inReview(): static
    {
        return $this->state(['status' => StarStatus::InReview]);
    }

    public function scheduled(string $date = '+1 day', ?User $by = null): static
    {
        return $this->inReview()->state(['scheduled_for' => $date, 'scheduled_by' => $by]);
    }

    public function published(): static
    {
        return $this->state(['status' => StarStatus::Published, 'published_at' => now()]);
    }
}

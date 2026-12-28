<?php

namespace Tests\Performance;

use App\Models\Star;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A page must not send more queries when it lists more profiles. Unlike a duration, their number is the same on every machine.
 */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, int}>
     */
    public static function pages(): array
    {
        return [
            'catalogue' => ['/', 2],
            'catalogue search' => ['/?search=a&category=film&sort=newest', 2],
            'catalogue search in biographies' => ['/?search=comedian', 2],
            'profile' => ['/stars/first', 2],
            'dashboard' => ['/dashboard', 3],
            'scheduled stars' => ['/dashboard?scheduled=1', 3],
            'form with its history' => ['/dashboard/stars/first', 3],
            'API list' => ['/api/v1/stars?per_page=50', 2],
            'API profile' => ['/api/v1/stars/first', 1],
        ];
    }

    #[DataProvider('pages')]
    public function test_the_number_of_queries_does_not_follow_the_number_of_profiles(string $url, int $most): void
    {
        $editor = User::factory()->editor()->create();
        $this->addStars('first');
        $few = $this->countQueries($editor, $url);

        $this->addStars();
        $many = $this->countQueries($editor, $url);

        $this->assertSame($few, $many);
        $this->assertLessThanOrEqual($most, $many);
    }

    private function addStars(?string $slug = null): void
    {
        $stars = Star::factory()->published()->count($slug === null ? 30 : 1)
            ->create(['name' => 'Valmont', 'category' => 'film', 'description' => 'A comedian', ...($slug === null ? [] : ['slug' => $slug])]);

        foreach ($slug === null ? [Star::query()->where('slug', 'first')->sole(), ...$stars] : $stars as $star) {
            $star->activities()->create(['user_id' => User::factory()->create()->id, 'type' => 'created', 'details' => []]);
        }
    }

    private function countQueries(User $user, string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->get($url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}

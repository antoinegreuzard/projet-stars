<?php

namespace Tests\Feature;

use App\Actions\Stars\CreateStar;
use App\Actions\Stars\UpdateStar;
use App\Data\StarData;
use App\Enums\StarCategory;
use App\Models\Star;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('regression')]
class StarStorageQuotaTest extends TestCase
{
    use RefreshDatabase;

    private const array VALID = ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_the_profile_limit_is_checked_before_an_image_is_stored(): void
    {
        config()->set('stars.profile_limits.per_user', 1);
        $user = User::factory()->create();
        Star::factory()->for($user, 'author')->create();

        $this->actingAs($user)->post('/dashboard/stars', [
            ...self::VALID,
            'image' => UploadedFile::fake()->image('blocked.jpg'),
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('stars', 1);
        $this->assertSame([], Storage::disk('public')->allFiles('stars'));
    }

    public function test_orphaned_profiles_still_count_towards_the_service_limit(): void
    {
        config()->set('stars.profile_limits.total', 1);
        $star = Star::factory()->create();
        $star->author->delete();

        $this->actingAs(User::factory()->create())
            ->post('/dashboard/stars', self::VALID)
            ->assertSessionHasErrors('name');

        $this->assertNull($star->refresh()->user_id);
        $this->assertDatabaseCount('stars', 1);
    }

    public function test_the_byte_limit_is_checked_before_an_image_is_stored(): void
    {
        $image = UploadedFile::fake()->image('blocked.jpg');
        config()->set('stars.image_limits.per_user_bytes', $this->bytes($image) - 1);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/stars', [
            ...self::VALID,
            'image' => $image,
        ])->assertSessionHasErrors('image');

        $this->assertDatabaseEmpty('stars');
        $this->assertSame([], Storage::disk('public')->allFiles('stars'));
    }

    public function test_replacements_cannot_bypass_the_aggregate_byte_limit(): void
    {
        $user = User::factory()->create();
        $used = UploadedFile::fake()->image('used.jpg');
        $usedPath = $used->store('stars', 'public');
        Star::factory()->for($user, 'author')->create(['image' => $usedPath, 'image_bytes' => $this->bytes($used)]);
        $target = Star::factory()->for($user, 'author')->create();
        $replacement = UploadedFile::fake()->image('replacement.jpg');
        config()->set(
            'stars.image_limits.per_user_bytes',
            $this->bytes($used) + $this->bytes($replacement) - 1,
        );

        $this->actingAs($user)->put("/dashboard/stars/{$target->slug}", [
            ...self::VALID,
            'image' => $replacement,
        ])->assertSessionHasErrors('image');

        $this->assertNull($target->refresh()->image);
        $this->assertSame([$usedPath], Storage::disk('public')->allFiles('stars'));
    }

    public function test_a_database_failure_removes_the_newly_stored_image(): void
    {
        $user = User::factory()->create();
        Schema::drop('star_activities');

        try {
            app(CreateStar::class)(
                $user,
                new StarData('Nora', 'Valmont', StarCategory::Film, image: UploadedFile::fake()->image('nora.jpg')),
            );
            $this->fail('The missing activity table should prevent persistence.');
        } catch (QueryException) {
            $this->assertDatabaseEmpty('stars');
            $this->assertSame([], Storage::disk('public')->allFiles('stars'));
        }
    }

    private function bytes(UploadedFile $file): int
    {
        $bytes = $file->getSize();

        return is_int($bytes) ? $bytes : throw new \RuntimeException('The fake image size should be available.');
    }

    public function test_a_replacement_takes_the_quota_lock_before_any_other_read(): void
    {
        $editor = User::factory()->editor()->create();
        $star = Star::factory()->create();
        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        app(UpdateStar::class)(
            $editor,
            $star,
            new StarData('Nora', 'Valmont', StarCategory::Film, image: UploadedFile::fake()->image('nora.jpg')),
        );

        $this->assertStringContainsString('star_quota_locks', $queries[0] ?? '');
    }
}

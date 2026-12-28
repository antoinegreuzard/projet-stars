<?php

namespace Tests\Feature;

use App\Actions\Stars\CreateStar;
use App\Actions\Stars\UpdateStar;
use App\Data\StarData;
use App\Enums\StarCategory;
use App\Models\Star;
use App\Models\StarActivity;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
        // Dropping the table would end the transaction of the test on MySQL.
        StarActivity::creating(fn (): bool => DB::table('missing')->insert(['id' => 1]));

        try {
            app(CreateStar::class)(
                $user,
                new StarData('Nora', 'Valmont', StarCategory::Film, image: UploadedFile::fake()->image('nora.jpg')),
            );
            $this->fail('A history entry that cannot be saved should prevent persistence.');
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

    public function test_an_update_takes_the_quota_lock_before_any_other_read(): void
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
            new StarData('Nora', 'Valmont', StarCategory::Film),
        );

        $this->assertStringContainsString('star_quota_locks', $queries[0] ?? '');
    }

    #[Group('regression')]
    public function test_profiles_cannot_exceed_their_owners_aggregate_history_limit(): void
    {
        $user = User::factory()->create();
        $first = Star::factory()->for($user, 'author')->create(['name' => 'Valmont']);
        app(UpdateStar::class)(
            $user,
            $first,
            new StarData($first->first_name, 'Weber', $first->category, $first->description, descriptionFr: $first->description_fr),
        );
        $storedBytes = $first->activities()->sole()->field_changes_bytes;
        config()->set('stars.history_limits.per_user_bytes', $storedBytes);

        $second = Star::factory()->for($user, 'author')->create(['name' => 'Valmont']);
        app(UpdateStar::class)(
            $user,
            $second,
            new StarData($second->first_name, 'Weber', $second->category, $second->description, descriptionFr: $second->description_fr),
        );

        $this->assertNotNull($first->activities()->sole()->field_changes);
        $this->assertSame('Weber', $second->refresh()->name);
        $edit = $second->activities()->sole();
        $this->assertNull($edit->field_changes);
        $this->assertSame(0, $edit->field_changes_bytes);
        $this->assertSame(['fields' => 'name', 'values' => 'limit'], $edit->details);
    }

    #[Group('regression')]
    public function test_profiles_without_an_author_share_one_history_limit(): void
    {
        $editor = User::factory()->editor()->create();
        [$first, $second] = Star::factory()->count(2)->create(['name' => 'Valmont', 'user_id' => null]);
        $own = Star::factory()->for($editor, 'author')->create(['name' => 'Valmont']);
        $rename = fn (Star $star): Star => app(UpdateStar::class)(
            $editor,
            $star,
            new StarData($star->first_name, 'Weber', $star->category, $star->description, descriptionFr: $star->description_fr),
        );

        $rename($first);
        config()->set('stars.history_limits.per_user_bytes', $first->activities()->sole()->field_changes_bytes);
        $rename($second);
        $rename($own);

        $this->assertNull($second->activities()->sole()->field_changes);
        $this->assertNotNull($own->activities()->sole()->field_changes);
    }

    #[Group('regression')]
    public function test_separate_accounts_cannot_exceed_the_global_history_limit(): void
    {
        $firstUser = User::factory()->create();
        $first = Star::factory()->for($firstUser, 'author')->create(['name' => 'Valmont']);
        app(UpdateStar::class)(
            $firstUser,
            $first,
            new StarData($first->first_name, 'Weber', $first->category, $first->description, descriptionFr: $first->description_fr),
        );
        $storedBytes = $first->activities()->sole()->field_changes_bytes;
        config()->set('stars.history_limits.total_bytes', $storedBytes);

        $secondUser = User::factory()->create();
        $second = Star::factory()->for($secondUser, 'author')->create(['name' => 'Valmont']);
        app(UpdateStar::class)(
            $secondUser,
            $second,
            new StarData($second->first_name, 'Weber', $second->category, $second->description, descriptionFr: $second->description_fr),
        );

        $this->assertNotNull($first->activities()->sole()->field_changes);
        $this->assertNull($second->activities()->sole()->field_changes);
        $this->assertSame('Weber', $second->refresh()->name);
    }
}

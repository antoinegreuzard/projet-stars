<?php

namespace Tests\Feature\Dashboard;

use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use App\Notifications\StarPublished;
use App\Notifications\StarReturned;
use App\Rules\SafeImageDimensions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class ManageStarsTest extends TestCase
{
    use RefreshDatabase;

    private const array VALID = ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'];

    public function test_guests_and_unverified_users_are_kept_out(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->actingAs(User::factory()->unverified()->create())->get('/dashboard')->assertRedirect('/verify-email');
    }

    public function test_contributors_see_their_own_stars_and_editors_see_all(): void
    {
        $contributor = User::factory()->create();
        Star::factory()->for($contributor, 'author')->create();
        Star::factory()->inReview()->create();

        $this->actingAs($contributor)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->has('stars.data', 1)
            ->where('counts.0.total', 1)
            ->where('counts.1.total', 0));

        $this->actingAs(User::factory()->editor()->create())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->has('stars.data', 2));
    }

    public function test_the_list_can_be_filtered_by_status(): void
    {
        Star::factory()->create();
        $inReview = Star::factory()->inReview()->create();

        $this->actingAs(User::factory()->editor()->create())->get('/dashboard?status=in_review')
            ->assertInertia(fn (Assert $page) => $page
                ->has('stars.data', 1)
                ->where('stars.data.0.id', $inReview->id));
    }

    public function test_a_contributor_creates_a_draft_with_a_portrait(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $image = UploadedFile::fake()->image('nora.jpg');

        $this->actingAs($user)->get('/dashboard/stars/create')->assertOk();
        $this->actingAs($user)->post('/dashboard/stars', [
            ...self::VALID,
            'description' => 'Plays detectives.',
            'image' => $image,
            'status' => 'published',
        ])->assertRedirect('/dashboard/stars/nora-valmont');

        $star = Star::query()->sole();
        $this->assertSame(StarStatus::Draft, $star->status);
        $this->assertSame($user->id, $star->user_id);
        $this->assertNotNull($star->image);
        $this->assertSame($image->getSize(), $star->image_bytes);
        Storage::disk('public')->assertExists($star->image);
        $this->assertDatabaseHas('star_activities', ['star_id' => $star->id, 'type' => 'created']);
    }

    #[Group('regression')]
    public function test_a_portrait_is_stored_without_its_metadata(): void
    {
        Storage::fake('public');
        $photo = (string) UploadedFile::fake()->image('nora.jpg')->getContent();
        $photo = substr($photo, 0, 2)."\xFF\xE1".pack('n', 17)."Exif\0\0GPS 48.85".substr($photo, 2);

        $this->actingAs(User::factory()->create())->post('/dashboard/stars', [
            ...self::VALID,
            'image' => UploadedFile::fake()->createWithContent('nora.jpg', $photo),
        ])->assertSessionHasNoErrors();

        $stored = (string) Storage::disk('public')->get((string) Star::query()->sole()->image);
        $this->assertStringNotContainsString('GPS', $stored);
        $this->assertNotFalse(getimagesizefromstring($stored));
    }

    public function test_two_stars_with_the_same_name_get_different_slugs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/stars', self::VALID);
        $this->actingAs($user)->post('/dashboard/stars', self::VALID);

        $this->assertSame(2, Star::query()->distinct()->count('slug'));
    }

    public function test_invalid_data_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/dashboard/stars', [
            'first_name' => '',
            'category' => 'astronaut',
            'image' => UploadedFile::fake()->create('cv.pdf', 10),
        ])->assertSessionHasErrors(['first_name', 'name', 'category', 'image']);

        $this->assertDatabaseEmpty('stars');
    }

    #[Group('regression')]
    public function test_portraits_over_the_dimension_limit_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/dashboard/stars', [
            ...self::VALID,
            'image' => UploadedFile::fake()->image('too-wide.png', SafeImageDimensions::MAX_WIDTH + 1, 1),
        ])->assertSessionHasErrors('image');

        $this->assertDatabaseEmpty('stars');
    }

    #[Group('regression')]
    public function test_a_damaged_portrait_does_not_cause_an_error(): void
    {
        Storage::fake('public');
        $photo = (string) UploadedFile::fake()->image('nora.jpg')->getContent();

        $this->actingAs(User::factory()->create())->post('/dashboard/stars', [
            ...self::VALID,
            'image' => UploadedFile::fake()->createWithContent('nora.jpg', substr($photo, 0, 20).'damaged'.substr($photo, 20)),
        ])->assertRedirect();
    }

    public function test_updating_the_portrait_deletes_the_old_file(): void
    {
        Storage::fake('public');
        $old = UploadedFile::fake()->image('old.jpg')->store('stars', 'public');
        $star = Star::factory()->create(['image' => $old]);

        $this->actingAs($star->author)->put("/dashboard/stars/{$star->slug}", [
            ...self::VALID,
            'image' => UploadedFile::fake()->image('new.jpg'),
        ])->assertRedirect();

        $new = $star->refresh()->image;
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);

        $this->actingAs($star->author)->put("/dashboard/stars/{$star->slug}", [...self::VALID, 'remove_image' => true]);

        $this->assertNull($star->refresh()->image);
        Storage::disk('public')->assertMissing($new);
    }

    public function test_the_history_records_the_changed_fields_only(): void
    {
        $star = Star::factory()->create([...self::VALID, 'description' => null]);
        $url = "/dashboard/stars/{$star->slug}";

        $this->actingAs($star->author)->put($url, self::VALID);
        $this->assertDatabaseEmpty('star_activities');

        $this->actingAs($star->author)->put($url, [...self::VALID, 'name' => 'Weber']);
        $this->assertSame(['fields' => 'name'], $star->activities()->sole()->details);

        $this->actingAs($star->author)->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Edit')
            ->where('activities.0.user', $star->author->name)
            ->where('can.transitions', ['in_review']));
    }

    public function test_a_biography_can_be_written_in_two_languages(): void
    {
        $star = Star::factory()->create([...self::VALID, 'description' => 'Plays detectives.']);

        $this->actingAs($star->author)->put("/dashboard/stars/{$star->slug}", [
            ...self::VALID,
            'description' => 'Plays detectives.',
            'description_fr' => 'Interprète des détectives.',
        ])->assertRedirect();

        $this->assertSame(['fields' => 'description_fr'], $star->activities()->sole()->details);
        $this->get("/stars/{$star->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('star.description', 'Plays detectives.')
            ->where('star.description_fr', 'Interprète des détectives.'));
    }

    public function test_a_contributor_only_edits_their_own_drafts(): void
    {
        $user = User::factory()->create();
        $others = Star::factory()->create();
        $published = Star::factory()->published()->for($user, 'author')->create();

        $this->actingAs($user)->get("/dashboard/stars/{$others->slug}")->assertForbidden();

        foreach ([$others, $published] as $star) {
            $this->actingAs($user)->put("/dashboard/stars/{$star->slug}", self::VALID)->assertForbidden();
            $this->actingAs($user)->delete("/dashboard/stars/{$star->slug}")->assertForbidden();
        }

        $this->actingAs($user)->get("/dashboard/stars/{$published->slug}")
            ->assertInertia(fn (Assert $page) => $page->where('can.update', false)->where('can.transitions', []));
    }

    public function test_deleting_a_star_deletes_its_portrait(): void
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('nora.jpg')->store('stars', 'public');
        $star = Star::factory()->create(['image' => $image]);

        $this->actingAs($star->author)->delete("/dashboard/stars/{$star->slug}")->assertRedirect('/dashboard');

        $this->assertModelMissing($star);
        Storage::disk('public')->assertMissing($image);
    }

    #[Group('regression')]
    public function test_a_star_named_create_does_not_take_the_address_of_the_form(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/dashboard/stars', ['first_name' => 'Create', 'name' => '!', 'category' => 'film']);

        $this->assertStringStartsWith('create-', Star::query()->sole()->slug);
    }

    #[Group('regression')]
    public function test_an_email_about_a_deleted_star_is_dropped(): void
    {
        config(['queue.default' => 'database']);
        $star = Star::factory()->published()->create();
        $star->author?->notify(new StarPublished($star));
        $star->author?->notify(new StarReturned($star, null));
        $star->delete();

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        $this->assertDatabaseEmpty('jobs');
        $this->assertDatabaseEmpty('failed_jobs');
    }
}

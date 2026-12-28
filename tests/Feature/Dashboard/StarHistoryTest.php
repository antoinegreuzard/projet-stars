<?php

namespace Tests\Feature\Dashboard;

use App\Models\Star;
use App\Models\StarActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class StarHistoryTest extends TestCase
{
    use RefreshDatabase;

    private const array VALID = ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['stars.mutation_rate_limits' => ['per_user' => 1000, 'per_ip' => 1000]]);
    }

    public function test_an_edit_keeps_the_old_and_new_values_of_the_changed_fields_only(): void
    {
        $star = $this->star(['description' => "Joue des détectives.\n\nDepuis 1998."]);

        $this->save($star, ['name' => 'Weber', 'category' => 'stage', 'description' => null]);

        $edit = $star->activities()->sole();
        $this->assertSame(['fields' => 'name, description, category'], $edit->details);
        $this->read($star, $edit)->assertOk()->assertExactJson(['data' => [
            ['field' => 'name', 'before' => 'Valmont', 'after' => 'Weber'],
            ['field' => 'category', 'before' => 'film', 'after' => 'stage'],
            ['field' => 'description', 'before' => "Joue des détectives.\n\nDepuis 1998.", 'after' => null],
        ]]);
    }

    public function test_long_texts_are_kept_whole(): void
    {
        $long = str_repeat('é', 4999).'😀';
        $star = $this->star(['description' => null, 'description_fr' => $long]);

        $this->save($star, ['description' => $long, 'description_fr' => null]);

        $edit = $star->activities()->sole();
        // What the model sends, not what is stored: MySQL writes it in its own way.
        $sent = (new StarActivity(['field_changes' => $edit->field_changes]))->getAttributes()['field_changes'];
        $this->assertSame(strlen(is_string($sent) ? $sent : ''), $edit->field_changes_bytes);
        $this->read($star, $edit)
            ->assertExactJson(['data' => [
                ['field' => 'description', 'before' => null, 'after' => $long],
                ['field' => 'description_fr', 'before' => $long, 'after' => null],
            ]]);
    }

    public function test_two_edits_each_show_what_they_replaced(): void
    {
        $star = $this->star();

        $this->save($star, ['name' => 'Weber']);
        $this->save($star, ['name' => 'Lang']);

        $this->assertSame(
            [['Valmont', 'Weber'], ['Weber', 'Lang']],
            $star->activities()->oldest('id')->get()
                ->map(fn (StarActivity $edit): array => [$edit->field_changes[0]['before'] ?? null, $edit->field_changes[0]['after'] ?? null])
                ->all(),
        );
    }

    public function test_the_change_and_its_history_are_saved_together(): void
    {
        $star = $this->star();
        StarActivity::created(fn () => throw new RuntimeException('The disk is full.'));

        $this->save($star, ['name' => 'Weber'], assertSaved: false)->assertServerError();

        $this->assertSame('Valmont', $star->refresh()->name);
        $this->assertDatabaseEmpty('star_activities');
    }

    public function test_a_portrait_is_only_said_to_be_added_replaced_or_removed(): void
    {
        Storage::fake('public');
        $star = $this->star();
        $portrait = fn (): UploadedFile => UploadedFile::fake()->image('portrait.jpg', 40, 50);

        $this->save($star, ['image' => $portrait()]);
        $first = (string) $star->refresh()->image;
        $this->save($star, ['image' => $portrait(), 'name' => 'Weber']);
        $this->save($star, ['name' => 'Weber', 'remove_image' => true]);

        Storage::disk('public')->assertMissing($first);
        [$added, $replaced, $removed] = $star->activities()->oldest('id')->get()->all();
        $this->assertSame(['fields' => 'image', 'portrait' => 'added'], $added->details);
        $this->assertSame(['fields' => 'name, image', 'portrait' => 'replaced'], $replaced->details);
        $this->assertSame(['fields' => 'image', 'portrait' => 'removed'], $removed->details);
        $this->read($star, $added)->assertNotFound();
        $this->read($star, $replaced)->assertJsonCount(1, 'data')->assertJsonPath('data.0.field', 'name');
    }

    #[Group('regression')]
    public function test_other_line_endings_alone_are_not_a_change(): void
    {
        Storage::fake('public');
        $star = $this->star(['description' => "One.\n\nTwo."]);

        // What a browser sends when the form has a file.
        $this->save($star, [
            'description' => "One.\r\n\r\nTwo.",
            'image' => UploadedFile::fake()->image('portrait.jpg', 40, 50),
        ]);

        $this->assertSame("One.\n\nTwo.", $star->refresh()->description);
        $this->assertSame('image', $star->activities()->sole()->details['fields']);
    }

    public function test_only_the_last_50_edits_keep_their_values(): void
    {
        $star = $this->star();
        $other = $this->star();
        $this->save($other, ['name' => 'Weber']);

        foreach (range(1, 50) as $number) {
            $this->save($star, ['name' => "Name {$number}"]);
        }
        $first = $star->activities()->oldest('id')->firstOrFail();
        $this->read($star, $first)->assertOk();

        $this->changeStatus($star, 'in_review');
        $this->changeStatus($star, 'draft');
        $this->read($star, $first)->assertOk();

        $this->save($star, ['name' => 'Name 51']);

        $this->read($star, $first)->assertNotFound();
        $this->assertSame(['fields' => 'name', 'values' => 'deleted'], $first->refresh()->details);
        $this->assertSame(0, $first->field_changes_bytes);
        $this->assertSame($star->user_id, $first->user_id);
        $this->assertSame(50, $star->activities()->whereNotNull('field_changes')->count());
        $this->assertSame(53, $star->activities()->count());
        $this->read($other, $other->activities()->sole())->assertOk();
    }

    public function test_an_entry_older_than_the_feature_stays_as_it_was(): void
    {
        $star = $this->star();
        $entry = $star->activities()->create(['user_id' => $star->user_id, 'type' => 'updated', 'details' => ['fields' => 'name']]);

        $this->actingAs($star->author)->get("/dashboard/stars/{$star->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('activities.0.details', ['fields' => 'name'])
            ->where('activities.0.has_values', false));
        $this->read($star, $entry)->assertNotFound();
    }

    public function test_the_author_and_editors_only_read_the_values(): void
    {
        $star = $this->star();
        $this->save($star, ['name' => 'Weber']);
        $star->refresh()->forceFill(['status' => 'published', 'published_at' => now()])->save();
        $edit = $star->activities()->sole();
        $addresses = [$this->url($star, "/{$edit->id}"), $this->url($star, '?before=1000')];

        foreach ($addresses as $url) {
            $this->actingAs($star->author)->getJson($url)->assertOk();
            $this->actingAs(User::factory()->editor()->create())->getJson($url)->assertOk();
            $this->actingAs(User::factory()->editor()->withoutTwoFactor()->create())->getJson($url)->assertForbidden();
            $this->actingAs(User::factory()->create())->getJson($url)->assertForbidden();
            $this->actingAs(User::factory()->unverified()->create())->getJson($url)->assertForbidden();
            $this->app['auth']->forgetGuards();
            $this->getJson($url)->assertUnauthorized();
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_an_entry_is_only_read_through_its_own_profile(): void
    {
        $star = $this->star();
        $others = $this->star();
        $this->save($others, ['name' => 'Weber']);

        $this->actingAs($star->author)
            ->getJson($this->url($star, "/{$others->activities()->sole()->id}"))
            ->assertNotFound();
    }

    public function test_deleting_the_account_keeps_the_values_and_deleting_the_profile_removes_them(): void
    {
        $star = $this->star();
        $this->save($star, ['name' => 'Weber']);
        $star->author?->delete();
        $editor = User::factory()->editor()->create();

        $edit = $star->activities()->sole();
        $this->assertNull($edit->user_id);
        $this->actingAs($editor)->getJson($this->url($star, "/{$edit->id}"))->assertJsonPath('data.0.before', 'Valmont');

        $this->actingAs($editor)->delete("/dashboard/stars/{$star->slug}")->assertRedirect();
        $this->assertDatabaseEmpty('star_activities');
    }

    public function test_the_page_does_not_receive_nor_load_the_texts(): void
    {
        $star = $this->star(['description' => 'A text that was replaced.']);
        $this->save($star, ['description' => 'Another one.']);

        DB::enableQueryLog();
        $response = $this->actingAs($star->author)->get("/dashboard/stars/{$star->slug}");
        $queries = collect(DB::getQueryLog())->pluck('query')->filter(fn (string $query): bool => str_contains($query, 'star_activities'));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('activities', 1)
            ->where('activities.0.has_values', true)
            ->missing('activities.0.field_changes'));
        $this->assertStringNotContainsString('A text that was replaced.', (string) $response->getContent());
        $this->assertNotEmpty($queries);
        $queries->each(fn (string $query) => $this->assertStringNotContainsString('select *', $query));
    }

    public function test_every_entry_can_be_reached(): void
    {
        $star = $this->star();
        $ids = $star->activities()->createMany(array_fill(0, 45, ['user_id' => $star->user_id, 'type' => 'created', 'details' => []]))
            ->pluck('id')->sortDesc()->values();

        $this->actingAs($star->author)->get("/dashboard/stars/{$star->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('activities', fn ($entries) => $entries->pluck('id')->all() === $ids->take(20)->all())
            ->where('hasOlderActivities', true));

        $second = $this->getJson($this->url($star, "?before={$ids[19]}"))->assertJsonPath('has_older', true);
        $this->assertSame($ids->slice(20, 20)->values()->all(), $second->json('data.*.id'));

        $last = $this->getJson($this->url($star, "?before={$ids[39]}"))->assertJsonPath('has_older', false);
        $this->assertSame($ids->slice(40)->values()->all(), $last->json('data.*.id'));
        $last->assertJsonPath('data.0.user', $star->author?->name);

        $this->getJson($this->url($star))->assertJsonValidationErrorFor('before');
        $this->getJson($this->url($star, '?before=x'))->assertJsonValidationErrorFor('before');
    }

    public function test_twenty_entries_offer_nothing_older(): void
    {
        $star = $this->star();
        $star->activities()->createMany(array_fill(0, 20, ['user_id' => $star->user_id, 'type' => 'created', 'details' => []]));

        $this->actingAs($star->author)->get("/dashboard/stars/{$star->slug}")->assertInertia(fn (Assert $page) => $page
            ->has('activities', 20)
            ->where('hasOlderActivities', false));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function star(array $values = []): Star
    {
        return Star::factory()->create([...self::VALID, 'description' => null, ...$values]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return TestResponse<Response>
     */
    private function save(Star $star, array $values, bool $assertSaved = true): TestResponse
    {
        $response = $this->actingAs($star->author ?? User::factory()->editor()->create())
            ->put("/dashboard/stars/{$star->slug}", [...self::VALID, ...$values]);

        return $assertSaved ? $response->assertSessionHasNoErrors()->assertRedirect() : $response;
    }

    private function changeStatus(Star $star, string $status): void
    {
        $this->patch("/dashboard/stars/{$star->slug}/status", ['status' => $status])->assertSessionHasNoErrors();
    }

    /**
     * @return TestResponse<Response>
     */
    private function read(Star $star, StarActivity $activity): TestResponse
    {
        return $this->actingAs($star->author ?? User::factory()->editor()->create())->getJson($this->url($star, "/{$activity->id}"));
    }

    private function url(Star $star, string $rest = ''): string
    {
        return "/dashboard/stars/{$star->slug}/history{$rest}";
    }
}

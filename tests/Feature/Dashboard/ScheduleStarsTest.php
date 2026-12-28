<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ActivityType;
use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\StarActivity;
use App\Models\User;
use App\Notifications\StarPublished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ScheduleStarsTest extends TestCase
{
    use RefreshDatabase;

    private const string DATE = '2027-07-14T07:00:00.000Z';

    private const string SAVED = '2027-07-14T07:00:00.000000Z';

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-07-01 12:00:00');
        Notification::fake();
        $this->editor = User::factory()->editor()->create();
    }

    public function test_an_editor_schedules_a_star_in_review(): void
    {
        $star = Star::factory()->inReview()->create();

        $this->schedule($star)->assertRedirect(route('dashboard.stars.edit', $star))->assertSessionHas('success');

        $star->refresh();
        $this->assertSame(StarStatus::InReview, $star->status);
        $this->assertSame(self::SAVED, $star->scheduled_for?->toJSON());
        $this->assertSame($this->editor->id, $star->scheduled_by);
        $entry = $star->activities()->sole();
        $this->assertSame(ActivityType::Scheduled, $entry->type);
        $this->assertSame($this->editor->id, $entry->user_id);
        $this->assertSame(['planned_for' => self::SAVED], $entry->details);
        Notification::assertNothingSent();
    }

    public function test_a_draft_goes_to_review_in_the_same_step(): void
    {
        $star = Star::factory()->create();

        $this->schedule($star)->assertSessionHasNoErrors();

        $this->assertSame(StarStatus::InReview, $star->refresh()->status);
        $this->assertNotNull($star->scheduled_for);
        $this->assertSame(['status_changed', 'scheduled'], $this->history($star));
        $this->assertFalse($star->author?->can('update', $star));
    }

    public function test_a_published_star_cannot_be_scheduled(): void
    {
        $star = Star::factory()->published()->create();

        $this->schedule($star)->assertSessionHasErrors('status');

        $this->assertNull($star->refresh()->scheduled_for);
        $this->assertSame([], $this->history($star));
    }

    public function test_only_those_who_may_publish_can_schedule_or_cancel(): void
    {
        $star = Star::factory()->scheduled()->create();
        $withoutSecondFactor = User::factory()->editor()->withoutTwoFactor()->create();

        foreach ([$star->author, $withoutSecondFactor, User::factory()->create()] as $user) {
            $this->assertNotNull($user);
            $this->schedule($star, user: $user)->assertForbidden();
            $this->cancel($star, $user)->assertForbidden();
        }

        auth()->logout();
        $this->put(route('dashboard.stars.schedule.update', $star), ['scheduled_for' => self::DATE])->assertRedirect(route('login'));
        $this->assertSame([], $this->history($star));
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function refusedDates(): array
    {
        return [
            'missing' => [null, 'Choose a date and a time.'],
            'now' => ['2027-07-01T12:00:00.000Z', 'Choose a time in the future.'],
            'past' => ['2027-06-30T12:00:00.000Z', 'Choose a time in the future.'],
            'more than a year' => ['2028-07-01T12:01:00.000Z', 'Choose a date within one year.'],
            'without its zone' => ['2027-07-14T07:00', 'Choose a date and a time.'],
            'in another zone' => ['2027-07-14T07:00:00+02:00', 'Choose a date and a time.'],
            'a word' => ['tomorrow', 'Choose a date and a time.'],
            'a list' => [['2027-07-14T07:00:00.000Z'], 'Choose a date and a time.'],
        ];
    }

    #[DataProvider('refusedDates')]
    public function test_a_date_is_refused_with_the_reason(mixed $date, string $reason): void
    {
        $star = Star::factory()->create();

        $this->schedule($star, $date)->assertSessionHasErrors(['scheduled_for' => $reason]);

        $this->assertSame(StarStatus::Draft, $star->refresh()->status);
    }

    public function test_a_date_can_be_one_year_ahead(): void
    {
        $this->schedule(Star::factory()->create(), '2028-07-01T12:00:00.000Z')->assertSessionHasNoErrors();
    }

    public function test_only_the_last_date_counts(): void
    {
        $star = Star::factory()->inReview()->create();
        $other = User::factory()->editor()->create();

        $this->schedule($star);
        $this->schedule($star);
        $this->schedule($star, '2027-07-20T07:00:00.000Z', $other);

        $this->assertSame($other->id, $star->refresh()->scheduled_by);
        $this->assertSame(['scheduled', 'rescheduled'], $this->history($star));
        $move = $star->activities()->where('type', ActivityType::Rescheduled)->sole();
        $this->assertSame($other->id, $move->user_id);
        $this->assertSame(['planned_for' => '2027-07-20T07:00:00.000000Z'], $move->details);
        $this->travelTo('2027-07-19 07:00:00');
        Artisan::call('stars:publish-scheduled');
        $this->assertSame(StarStatus::InReview, $star->refresh()->status);
    }

    public function test_a_cancelled_star_stays_in_review(): void
    {
        $star = Star::factory()->scheduled(self::DATE, $this->editor)->create();

        $this->cancel($star)->assertSessionHas('success');
        $this->cancel($star)->assertSessionHasErrors('status');

        $star->refresh();
        $this->assertNull($star->scheduled_for);
        $this->assertNull($star->scheduled_by);
        $entry = $star->activities()->sole();
        $this->assertSame(ActivityType::ScheduleCancelled, $entry->type);
        $this->assertSame($this->editor->id, $entry->user_id);
        $this->assertSame(['planned_for' => self::SAVED], $entry->details);
        $this->travelTo('2027-07-15 07:00:00');
        Artisan::call('stars:publish-scheduled');
        $this->assertSame(StarStatus::InReview, $star->refresh()->status);
    }

    public function test_publishing_at_once_replaces_the_planned_publication(): void
    {
        $star = Star::factory()->scheduled(self::DATE, $this->editor)->create();

        $this->changeStatus($star, 'published');
        $this->travelTo('2027-07-15 07:00:00');
        Artisan::call('stars:publish-scheduled');

        $this->assertNull($star->refresh()->scheduled_for);
        $this->assertSame('2027-07-01', $star->published_at?->toDateString());
        $this->assertEquals(
            ['from' => 'in_review', 'to' => 'published', 'plan' => 'cancelled', 'planned_for' => self::SAVED],
            $star->activities()->sole()->details,
        );
        Notification::assertSentToTimes($star->author, StarPublished::class, 1);
    }

    public function test_the_author_can_only_change_the_text_by_cancelling_the_date(): void
    {
        $star = Star::factory()->scheduled(self::DATE, $this->editor)->create();
        $author = $star->author;
        $this->assertNotNull($author);
        $form = ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'];

        $this->actingAs($author)->put(route('dashboard.stars.update', $star), $form)->assertForbidden();
        $this->changeStatus($star, 'draft', $author)->assertSessionHasNoErrors();
        $this->put(route('dashboard.stars.update', $star), $form)->assertSessionHasNoErrors();
        $this->changeStatus($star, 'in_review', $author);

        $this->assertNull($star->refresh()->scheduled_for);
    }

    #[Group('regression')]
    public function test_a_text_changed_since_the_page_was_opened_is_not_scheduled_unread(): void
    {
        $star = Star::factory()->scheduled(self::DATE, $this->editor)->create();
        $seen = $star->refresh()->version();
        $author = $star->author;
        $this->assertNotNull($author);
        // All in the same second: the time is frozen.
        $this->changeStatus($star, 'draft', $author);
        $this->put(route('dashboard.stars.update', $star), ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film', 'description' => 'Unread.']);
        $this->changeStatus($star, 'in_review', $author);

        $this->actingAs($this->editor)
            ->put(route('dashboard.stars.schedule.update', $star), ['scheduled_for' => self::DATE, 'seen' => $seen])
            ->assertSessionHasErrors('status');

        $this->assertNull($star->refresh()->scheduled_for);
        $this->put(route('dashboard.stars.schedule.update', $star), ['scheduled_for' => self::DATE, 'seen' => $star->version()])
            ->assertSessionHasNoErrors();
        $this->put(route('dashboard.stars.schedule.update', $star), ['scheduled_for' => self::DATE, 'seen' => ['a list']])
            ->assertSessionHasErrors('seen');
    }

    public function test_a_correction_by_an_editor_keeps_the_date(): void
    {
        $star = Star::factory()->scheduled(self::DATE, $this->editor)->create();

        $this->actingAs($this->editor)->put(route('dashboard.stars.update', $star), [
            'first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film', 'description' => 'Corrected.',
        ]);

        $this->travelTo('2027-07-14 07:00:00');
        Artisan::call('stars:publish-scheduled');
        $this->get(route('stars.show', $star))->assertInertia(fn (Assert $page) => $page->where('star.description', 'Corrected.'));
    }

    public function test_nothing_is_saved_when_the_history_fails(): void
    {
        $star = Star::factory()->create();
        StarActivity::creating(function (StarActivity $entry): void {
            if ($entry->type === ActivityType::Scheduled) {
                throw new RuntimeException('Disk full.');
            }
        });

        $this->schedule($star)->assertServerError();

        $this->assertSame(StarStatus::Draft, $star->refresh()->status);
        $this->assertNull($star->scheduled_for);
        $this->assertSame([], $this->history($star));
    }

    public function test_visitors_do_not_see_a_scheduled_star(): void
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('nora.jpg')->store('stars', 'public');
        $star = Star::factory()->scheduled()->create(['image' => $image]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('stars.data', 0));
        $this->get(route('stars.show', $star))->assertNotFound();
        $this->get(route('stars.portrait', $star))->assertNotFound();
        $this->get(route('sitemap'))->assertDontSee($star->slug);
        $this->getJson('/api/v1/stars')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/stars/{$star->slug}")->assertNotFound();
        // The portrait does exist.
        $this->actingAs($this->editor)->get(route('stars.portrait', $star))->assertOk();
    }

    public function test_the_dashboard_filters_the_scheduled_stars_the_nearest_first(): void
    {
        Star::factory()->inReview()->create();
        Star::factory()->create();
        foreach (['b' => '2027-07-20', 'a' => '2027-07-30', 'c' => '2027-07-10'] as $slug => $date) {
            Star::factory()->scheduled($date)->create(['slug' => $slug, 'name' => $slug]);
        }

        $this->actingAs($this->editor)->get(route('dashboard', ['scheduled' => 1]))->assertInertia(fn (Assert $page) => $page
            ->where('stars.data.0.slug', 'c')
            ->where('stars.data.1.slug', 'b')
            ->where('stars.data.2.slug', 'a')
            ->has('stars.data', 3)
            ->where('stars.data.0.scheduled_for', '2027-07-10T00:00:00.000000Z')
            ->where('filters.scheduled', true)
            ->where('scheduledCount', 3)
            ->where('counts.1', ['status' => 'in_review', 'total' => 4]));
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->has('stars.data', 5)->where('filters.scheduled', false));
        $this->get(route('dashboard', ['scheduled' => 'maybe']))->assertSessionHasErrors('scheduled');
    }

    public function test_an_author_sees_the_date_of_their_own_stars_only(): void
    {
        $star = Star::factory()->scheduled(self::DATE, $this->editor)->create();
        Star::factory()->scheduled()->create();
        $author = $star->author;
        $this->assertNotNull($author);

        $this->actingAs($author)->get(route('dashboard', ['scheduled' => 1]))->assertInertia(fn (Assert $page) => $page
            ->has('stars.data', 1)
            ->where('stars.data.0.scheduled_for', self::SAVED)
            ->where('scheduledCount', 1));
        $this->get(route('dashboard.stars.edit', $star))->assertInertia(fn (Assert $page) => $page
            ->where('star.scheduled_for', self::SAVED)
            ->where('can.transitions', ['draft']));
    }

    public function test_the_public_page_does_not_give_the_date(): void
    {
        $star = Star::factory()->scheduled()->create();

        $this->actingAs($this->editor)->get(route('stars.show', $star))
            ->assertInertia(fn (Assert $page) => $page->missing('star.scheduled_for'));
    }

    /**
     * @return TestResponse<Response>
     */
    private function schedule(Star $star, mixed $date = self::DATE, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->editor)
            ->put(route('dashboard.stars.schedule.update', $star), ['scheduled_for' => $date]);
    }

    /**
     * @return TestResponse<Response>
     */
    private function cancel(Star $star, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->editor)->delete(route('dashboard.stars.schedule.destroy', $star));
    }

    /**
     * @return TestResponse<Response>
     */
    private function changeStatus(Star $star, string $status, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->editor)->patch(route('dashboard.stars.status', $star), ['status' => $status]);
    }

    /**
     * @return list<string>
     */
    private function history(Star $star): array
    {
        return array_values($star->activities()->oldest('id')->get()->map(fn (StarActivity $entry): string => $entry->type->value)->all());
    }
}

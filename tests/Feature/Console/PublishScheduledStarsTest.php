<?php

namespace Tests\Feature\Console;

use App\Actions\Stars\CancelStarSchedule;
use App\Actions\Stars\PublishScheduledStar;
use App\Actions\Stars\ScheduleStar;
use App\Enums\StarStatus;
use App\Enums\UserRole;
use App\Models\Star;
use App\Models\User;
use App\Notifications\StarPublished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

class PublishScheduledStarsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-07-14 07:00:00');
        Notification::fake();
    }

    public function test_the_command_runs_every_minute(): void
    {
        // Through the console: the schedule is empty until it starts.
        Artisan::call('schedule:list', ['--json' => true]);

        $events = json_decode(Artisan::output(), true);
        $this->assertIsArray($events);
        $this->assertSame(['* * * * *'], Arr::pluck(
            Arr::where($events, fn (mixed $event): bool => is_array($event) && str_contains((string) json_encode($event), 'stars:publish-scheduled')),
            'expression',
        ));
    }

    public function test_a_star_is_published_at_its_time_and_not_before(): void
    {
        $star = Star::factory()->scheduled('2027-07-14 07:01:00')->create();

        $this->travelTo('2027-07-14 07:00:59');
        $this->publish();
        $this->assertSame(StarStatus::InReview, $star->refresh()->status);
        $this->get(route('stars.show', $star))->assertNotFound();

        $this->travelTo('2027-07-14 07:01:00');
        $this->publish();
        $this->assertSame(StarStatus::Published, $star->refresh()->status);
        $this->get(route('stars.show', $star))->assertOk();
    }

    public function test_it_does_the_same_as_an_editor_who_publishes(): void
    {
        $editor = User::factory()->editor()->create();
        $star = Star::factory()->scheduled('2027-07-14 07:00:00', $editor)->create();

        $this->publish();

        $star->refresh();
        $this->assertTrue($star->published_at?->equalTo(now()));
        $this->assertNull($star->scheduled_for);
        $this->assertNull($star->scheduled_by);
        $entry = $star->activities()->sole();
        $this->assertSame($editor->id, $entry->user_id);
        $this->assertEquals([
            'from' => 'in_review',
            'to' => 'published',
            'plan' => 'done',
            'planned_for' => '2027-07-14T07:00:00.000000Z',
        ], $entry->details);
        Notification::assertSentToTimes($star->author, StarPublished::class, 1);
    }

    public function test_a_publication_missed_during_a_stop_takes_place_with_its_real_date(): void
    {
        $star = Star::factory()->scheduled('2027-07-11 07:00:00')->create();

        $this->publish();

        $this->assertTrue($star->refresh()->published_at?->equalTo(now()));
    }

    public function test_it_takes_place_once(): void
    {
        $star = Star::factory()->scheduled('2027-07-14 07:00:00')->create();

        $this->publish();
        $this->publish();
        // What a second process does when it has read its list before the first one was done.
        $this->assertFalse(app(PublishScheduledStar::class)($star));

        $this->assertSame(1, $star->activities()->count());
        Notification::assertSentToTimes($star->author, StarPublished::class, 1);
    }

    public function test_a_date_moved_or_cancelled_at_the_last_moment_is_respected(): void
    {
        $editor = User::factory()->editor()->create();
        [$moved, $cancelled, $deleted] = Star::factory()->scheduled('2027-07-14 07:00:00')->count(3)->create();
        app(ScheduleStar::class)($editor, $moved, now()->addDay());
        app(CancelStarSchedule::class)($editor, $cancelled);
        $deleted->delete();

        // These still hold the date that they were read with.
        foreach ([$moved, $cancelled, $deleted] as $star) {
            $this->assertFalse(app(PublishScheduledStar::class)($star));
        }

        $this->assertSame(StarStatus::InReview, $moved->refresh()->status);
        $this->assertSame(StarStatus::InReview, $cancelled->refresh()->status);
    }

    #[Group('regression')]
    public function test_a_page_opened_before_the_publication_does_not_undo_it(): void
    {
        $editor = User::factory()->editor()->create();
        $star = Star::factory()->scheduled('2027-07-14 07:00:00', $editor)->create();
        $seen = $star->refresh()->version();

        $author = $star->author;
        $this->assertNotNull($author);

        $this->publish();
        // The author may not unpublish, but has to be told what happened rather than turned away.
        foreach ([$editor, $author] as $user) {
            $this->actingAs($user)
                ->patch(route('dashboard.stars.status', $star), ['status' => 'draft', 'seen' => $seen])
                ->assertSessionHasErrors('status');
        }
        $this->patch(route('dashboard.stars.status', $star), ['status' => 'draft'])->assertForbidden();
        $this->actingAs(User::factory()->create())
            ->patch(route('dashboard.stars.status', $star), ['status' => 'draft', 'seen' => $seen])
            ->assertForbidden();

        $this->assertSame(StarStatus::Published, $star->refresh()->status);
        $this->assertSame(1, $star->activities()->count());
        Notification::assertCount(1);
        // From the page as it is now, the same decision is accepted.
        $this->actingAs($editor)
            ->patch(route('dashboard.stars.status', $star), ['status' => 'draft', 'seen' => $star->version()])
            ->assertSessionHasNoErrors();
        $this->assertSame(StarStatus::Draft, $star->refresh()->status);
    }

    public function test_an_email_that_fails_is_reported_and_does_not_pass_for_a_failed_publication(): void
    {
        Exceptions::fake();
        Notification::swap(new class extends NotificationFake
        {
            public function send($notifiables, $notification): never
            {
                throw new RuntimeException('Mail server down.');
            }
        });
        $star = Star::factory()->scheduled('2027-07-14 07:00:00')->create();

        $this->publish();

        $this->assertSame(StarStatus::Published, $star->refresh()->status);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_a_failure_does_not_hold_back_the_others(): void
    {
        Exceptions::fake();
        [$first, $broken, $last] = Star::factory()->scheduled('2027-07-14 07:00:00')->count(3)->create();
        $fails = true;
        Star::saving(function (Star $star) use ($broken, &$fails): void {
            if ($fails && $star->is($broken)) {
                throw new RuntimeException('Disk full.');
            }
        });

        $this->publish(exitCode: 1);

        $this->assertSame(StarStatus::Published, $first->refresh()->status);
        $this->assertSame(StarStatus::InReview, $broken->refresh()->status);
        $this->assertSame(0, $broken->activities()->count());
        $this->assertSame(StarStatus::Published, $last->refresh()->status);
        Exceptions::assertReported(RuntimeException::class);

        $fails = false;
        $this->publish();
        $this->assertSame(StarStatus::Published, $broken->refresh()->status);
    }

    public function test_the_decision_outlives_the_role_and_the_account_of_its_editor(): void
    {
        $demoted = User::factory()->editor()->create();
        $gone = User::factory()->editor()->create();
        $first = Star::factory()->scheduled('2027-07-14 07:00:00', $demoted)->create();
        $second = Star::factory()->scheduled('2027-07-14 07:00:00', $gone)->create();
        $demoted->forceFill(['role' => UserRole::Contributor])->save();
        $gone->delete();

        $this->publish();

        $this->assertSame(StarStatus::Published, $first->refresh()->status);
        $this->assertSame(StarStatus::Published, $second->refresh()->status);
        $this->assertNull($second->activities()->sole()->user_id);
        Notification::assertSentTo($second->author, StarPublished::class);
    }

    public function test_nobody_is_told_when_the_author_left_or_chose_the_date(): void
    {
        $editor = User::factory()->editor()->create();
        $own = Star::factory()->for($editor, 'author')->scheduled('2027-07-14 07:00:00', $editor)->create();
        $orphan = Star::factory()->scheduled('2027-07-14 07:00:00', $editor)->create();
        $orphan->author?->delete();

        $this->publish();

        $this->assertSame(StarStatus::Published, $own->refresh()->status);
        $this->assertSame(StarStatus::Published, $orphan->refresh()->status);
        Notification::assertNothingSent();
    }

    private function publish(int $exitCode = 0): void
    {
        $this->artisan('stars:publish-scheduled')->assertExitCode($exitCode)->run();
    }
}

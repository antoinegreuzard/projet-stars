<?php

namespace Tests\Feature\Dashboard;

use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use App\Notifications\StarReturned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ReviewCommentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_author_reads_why_their_star_came_back(): void
    {
        Notification::fake();
        $star = Star::factory()->inReview()->create();
        $editor = User::factory()->editor()->create();

        $this->changeStatus($editor, $star, ['status' => 'draft', 'comment' => "Add a date.\nAnd a place."])->assertRedirect();

        $this->assertSame(StarStatus::Draft, $star->refresh()->status);
        $this->actingAs($star->author)->get("/dashboard/stars/{$star->slug}")->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('returned.details.comment', "Add a date.\nAnd a place.")
                ->where('returned.user', $editor->name)
                ->where('activities.0.details.comment', "Add a date.\nAnd a place.")
        );
        Notification::assertSentTo(
            $star->author,
            fn (StarReturned $notification): bool => $notification->via() === ['mail']
                && array_slice($notification->toMail()->introLines, -2) === ['Add a date.', 'And a place.']
                && $notification->toMail()->actionUrl === route('dashboard.stars.edit', $star),
        );
    }

    public function test_a_comment_is_optional(): void
    {
        Notification::fake();
        $star = Star::factory()->published()->create();

        $this->changeStatus(User::factory()->editor()->create(), $star, ['status' => 'draft', 'comment' => ' '])
            ->assertSessionHasNoErrors();

        // MySQL does not keep the order of the keys.
        $this->assertEquals(['from' => 'published', 'to' => 'draft'], $star->activities()->sole()->details);
        $this->actingAs($star->author)->get("/dashboard/stars/{$star->slug}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('returned', null));
        Notification::assertSentTo(
            $star->author,
            fn (StarReturned $notification): bool => count($notification->toMail()->introLines) === 1,
        );
    }

    public function test_the_comment_leaves_the_top_of_the_page_once_submitted_again(): void
    {
        $star = Star::factory()->inReview()->create();
        $this->changeStatus(User::factory()->editor()->create(), $star, ['status' => 'draft', 'comment' => 'Add a date.']);
        $this->changeStatus($star->author, $star, ['status' => 'in_review']);

        $page = fn () => $this->actingAs($star->author)->get("/dashboard/stars/{$star->slug}");
        $page()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('returned', null)
                ->where('activities.1.details.comment', 'Add a date.')
        );

        $this->changeStatus($star->author, $star, ['status' => 'draft']);
        $page()->assertInertia(fn (AssertableInertia $page) => $page->where('returned', null));
    }

    public function test_taking_back_ones_own_star_sends_no_email(): void
    {
        Notification::fake();
        $star = Star::factory()->inReview()->create();

        $this->changeStatus($star->author, $star, ['status' => 'draft'])->assertRedirect();

        Notification::assertNothingSent();
    }

    public function test_a_misplaced_or_long_comment_is_refused(): void
    {
        $star = Star::factory()->inReview()->create();
        $editor = User::factory()->editor()->create();

        $this->changeStatus($editor, $star, ['status' => 'published', 'comment' => 'Great.'])->assertSessionHasErrors('comment');
        $this->changeStatus($editor, $star, ['status' => 'draft', 'comment' => str_repeat('a', 2001)])->assertSessionHasErrors('comment');

        $this->assertSame(StarStatus::InReview, $star->refresh()->status);
    }

    /**
     * @param  array<string, string>  $data
     */
    private function changeStatus(User $user, Star $star, array $data): TestResponse
    {
        return $this->actingAs($user)->patch("/dashboard/stars/{$star->slug}/status", $data);
    }
}

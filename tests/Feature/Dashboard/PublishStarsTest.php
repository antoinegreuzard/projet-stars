<?php

namespace Tests\Feature\Dashboard;

use App\Actions\Stars\ChangeStarStatus;
use App\Actions\Stars\DeleteStar;
use App\Actions\Stars\UpdateStar;
use App\Data\StarData;
use App\Enums\StarCategory;
use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use App\Notifications\StarPublished;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PublishStarsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_contributor_submits_and_takes_back_a_draft(): void
    {
        $star = Star::factory()->create();

        $this->changeStatus($star->author, $star, 'in_review')->assertRedirect();
        $this->assertSame(StarStatus::InReview, $star->refresh()->status);

        $this->changeStatus($star->author, $star, 'draft')->assertRedirect();
        $this->assertSame(StarStatus::Draft, $star->refresh()->status);
    }

    public function test_a_contributor_cannot_publish_or_unpublish(): void
    {
        $draft = Star::factory()->create();
        $published = Star::factory()->published()->create();

        $this->changeStatus($draft->author, $draft, 'published')->assertForbidden();
        $this->changeStatus($published->author, $published, 'draft')->assertForbidden();
    }

    public function test_an_editor_publishes_and_the_author_is_told(): void
    {
        Notification::fake();
        $star = Star::factory()->inReview()->create();
        $editor = User::factory()->editor()->create();

        $this->changeStatus($editor, $star, 'published')->assertRedirect();

        $star->refresh();
        $this->assertSame(StarStatus::Published, $star->status);
        $this->assertNotNull($star->published_at);
        // MySQL does not keep the order of the keys.
        $this->assertEquals(['from' => 'in_review', 'to' => 'published'], $star->activities()->sole()->details);
        Notification::assertSentTo(
            $star->author,
            fn (StarPublished $notification): bool => $notification->via() === ['mail']
                && $notification->toMail()->actionUrl === route('stars.show', $star),
        );
    }

    public function test_an_editor_is_not_told_about_their_own_star(): void
    {
        Notification::fake();
        $editor = User::factory()->editor()->create();

        $this->changeStatus($editor, Star::factory()->for($editor, 'author')->create(), 'published');

        Notification::assertNothingSent();
    }

    public function test_unpublishing_clears_the_publication_date(): void
    {
        $star = Star::factory()->published()->create();

        $this->changeStatus(User::factory()->editor()->create(), $star, 'draft');

        $this->assertNull($star->refresh()->published_at);
    }

    public function test_a_change_outside_the_workflow_is_refused(): void
    {
        $star = Star::factory()->published()->create();

        $this->changeStatus(User::factory()->editor()->create(), $star, 'in_review')->assertSessionHasErrors('status');

        $this->assertSame(StarStatus::Published, $star->refresh()->status);
    }

    /**
     * The star is loaded before another request publishes it.
     */
    public function test_an_outdated_star_does_not_get_around_the_rules(): void
    {
        $star = Star::factory()->inReview()->create();
        $author = $star->author;
        $outdated = Star::query()->findOrFail($star->id);
        app(ChangeStarStatus::class)(User::factory()->editor()->create(), $star, StarStatus::Published);

        $attempts = [
            fn () => app(ChangeStarStatus::class)($author, $outdated, StarStatus::Draft),
            fn () => app(UpdateStar::class)($author, $outdated, new StarData('New', 'Name', StarCategory::Film, null)),
            fn () => app(DeleteStar::class)($author, $outdated),
        ];

        foreach ($attempts as $attempt) {
            $this->assertThrows($attempt, AuthorizationException::class);
        }

        $this->assertSame(StarStatus::Published, $star->refresh()->status);
    }

    private function changeStatus(User $user, Star $star, string $status): TestResponse
    {
        return $this->actingAs($user)->patch("/dashboard/stars/{$star->slug}/status", ['status' => $status]);
    }
}

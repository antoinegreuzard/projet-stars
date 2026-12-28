<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Enums\StarStatus;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Star;
use App\Models\User;
use App\Notifications\StarPublished;
use App\Notifications\StarReturned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('browsers')]
    public function test_the_first_visit_follows_the_browser(string $accepted, string $expected): void
    {
        $this->get('/', ['Accept-Language' => $accepted])
            ->assertSee("<html lang=\"$expected\">", escape: false)
            ->assertInertia(fn (Assert $page) => $page->where('language', $expected));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function browsers(): array
    {
        return [
            'French' => ['fr-FR,fr;q=0.9,en;q=0.8', 'fr'],
            'Canadian French' => ['fr-CA', 'fr'],
            'English first' => ['en-GB,en;q=0.9,fr;q=0.5', 'en'],
            'neither' => ['de-DE,de;q=0.9', 'en'],
            'nothing' => ['', 'en'],
        ];
    }

    public function test_a_visitor_can_choose_a_language(): void
    {
        $this->from('/?category=music')->put('/language', ['language' => 'fr'])
            ->assertRedirect('/?category=music')
            ->assertCookie('language', 'fr');

        $this->withCookie('language', 'fr')->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('language', 'fr'));
    }

    public function test_an_unknown_language_is_refused(): void
    {
        $this->put('/language', ['language' => 'de'])->assertSessionHasErrors('language');
        $this->withCookie('language', 'de')->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('language', 'en'));
    }

    public function test_the_choice_follows_the_account_to_a_new_browser(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/language', ['language' => 'fr']);

        $this->assertSame(Language::French, $user->refresh()->locale);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('language', 'fr'));
        $this->withCookie('language', 'en')->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('language', 'en'));
    }

    public function test_the_shared_demo_accounts_keep_no_language(): void
    {
        config(['demo.enabled' => true]);
        $user = User::factory()->create();

        $this->actingAs($user)->put('/language', ['language' => 'fr'])->assertCookie('language', 'fr');

        $this->assertNull($user->refresh()->locale);
    }

    public function test_a_new_account_starts_in_the_language_of_the_page(): void
    {
        $this->withCookie('language', 'fr')->post('/register', [
            'name' => 'Sacha',
            'email' => 'sacha@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ])
            ->assertSessionHas('status', 'Si ces informations conviennent, la suite vous attend dans votre boîte de réception.');

        $this->assertSame(Language::French, User::query()->sole()->locale);
    }

    public function test_messages_are_translated(): void
    {
        $this->withCookie('language', 'fr')->actingAs(User::factory()->create());

        $this->post('/dashboard/stars', ['name' => 'Valmont', 'category' => 'film'])
            ->assertSessionHasErrors(['first_name' => "Le champ «\u{a0}prénom\u{a0}» est obligatoire."]);
        $this->post('/dashboard/stars', ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'])
            ->assertSessionHas('success', 'Brouillon enregistré.');
    }

    public function test_the_waiting_time_for_a_new_link_is_translated(): void
    {
        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();

        $this->withCookie('language', 'fr')->actingAs($user)->post('/email/verification-notification')
            ->assertSessionHas('status', 'Nous avons envoyé un lien à cette adresse il y a moins d’une heure. Vous pourrez en demander un autre dans 60 minutes.');
    }

    public function test_limits_are_translated_on_the_site_and_not_in_the_api(): void
    {
        config(['stars.profile_limits.per_user' => 0]);
        $star = ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'];
        $user = User::factory()->create();
        $this->withCookie('language', 'fr')->actingAs($user);

        $this->postJson('/api/v1/stars', $star, ['Accept-Language' => 'fr'])
            ->assertJsonPath('errors.name.0', 'You have reached the profile limit.');
        $this->actingAs($user, 'web')->post('/dashboard/stars', $star)
            ->assertSessionHasErrors(['name' => 'Vous avez atteint le nombre maximal de profils.']);
    }

    public function test_a_partial_reload_gives_the_current_language(): void
    {
        $this->withCookie('language', 'fr')->get('/', [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? '',
            'X-Inertia-Partial-Component' => 'Stars/Index',
            'X-Inertia-Partial-Data' => 'stars',
        ])
            ->assertJsonPath('props.language', 'fr')
            ->assertJsonMissingPath('props.categories');
    }

    public function test_error_pages_have_the_language_and_the_menu(): void
    {
        foreach (['/stars/nobody', '/nowhere'] as $address) {
            $this->withCookie('language', 'fr')->get($address)
                ->assertNotFound()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Error')
                    ->where('language', 'fr')
                    ->has('auth')
                    ->has('ziggy'));
        }
    }

    public function test_emails_use_the_language_of_their_reader(): void
    {
        $author = User::factory()->create(['locale' => Language::French]);
        $star = Star::factory()->for($author, 'author')->create(['first_name' => 'Nora', 'name' => 'Valmont']);
        $this->assertSame('fr', $author->preferredLocale());

        app()->setLocale('fr');
        $returned = (new StarReturned($star, 'Trop court.'))->toMail();
        $this->assertSame('Le profil de Nora Valmont revient en brouillon', $returned->subject);
        $this->assertSame('Ouvrir le brouillon', $returned->actionText);
        $this->assertStringContainsString('Cordialement,', (string) $returned->render());
        $this->assertSame('Le profil de Nora Valmont est publié', (new StarPublished($star))->toMail()->subject);
    }

    public function test_the_author_reads_french_when_the_editor_works_in_english(): void
    {
        config(['queue.default' => 'sync', 'mail.default' => 'array']);
        $author = User::factory()->create(['locale' => Language::French]);
        $star = Star::factory()->for($author, 'author')->create(['status' => StarStatus::InReview]);

        $this->actingAs(User::factory()->editor()->create())
            ->patch("/dashboard/stars/{$star->slug}/status", ['status' => 'draft'])
            ->assertSessionHas('success', 'Moved back to drafts.');

        $sent = app('mailer')->getSymfonyTransport()->messages()->sole();
        $this->assertStringContainsString('revient en brouillon', $sent->getOriginalMessage()->getSubject());
    }

    public function test_the_api_stays_in_english(): void
    {
        $this->postJson('/api/v1/tokens', [], ['Accept-Language' => 'fr'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The email field is required.');
    }

    /**
     * The build already refuses a missing text. This checks the values inside the texts, and Laravel's own messages.
     */
    public function test_translations_are_complete(): void
    {
        $values = function (string $text): array {
            preg_match_all('/:[a-zA-Z]+/', $text, $found);

            return collect($found[0])->unique()->sort()->values()->all();
        };

        foreach (File::json(lang_path('fr.json')) as $english => $french) {
            $this->assertSame($values($english), $values($french), $english);
        }

        foreach (['auth', 'passwords', 'validation'] as $file) {
            $english = Arr::except(require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/$file.php"), ['custom', 'attributes']);
            $french = Arr::except(require lang_path("fr/$file.php"), ['attributes']);
            $this->assertEqualsCanonicalizing(array_keys(Arr::dot($english)), array_keys(Arr::dot($french)), $file);
        }
    }
}

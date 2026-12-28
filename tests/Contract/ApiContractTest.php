<?php

namespace Tests\Contract;

use App\Models\Star;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tighten\Ziggy\Ziggy;

class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    private const string STARS = '/api/v1/stars';

    private const string STAR = '/api/v1/stars/{slug}';

    private const string STATUS = '/api/v1/stars/{slug}/status';

    private const string TOKENS = '/api/v1/tokens';

    private const array VALID = ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'];

    private ApiContract $contract;

    protected function setUp(): void
    {
        parent::setUp();

        $this->contract = ApiContract::published();
    }

    public function test_every_route_is_documented_and_nothing_else(): void
    {
        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/'))
            ->flatMap(fn (Route $route): array => array_map(
                fn (string $method): string => "{$method} /".str_replace('{star}', '{slug}', $route->uri()),
                array_diff($route->methods(), ['HEAD']),
            ))
            ->sort()
            ->values()
            ->all();

        $this->assertSame($routes, $this->contract->operations());
    }

    public function test_the_published_documentation_matches_the_code(): void
    {
        $directory = storage_path('framework/testing/api-docs');
        config(['l5-swagger.defaults.paths.docs' => $directory]);

        $this->artisan('l5-swagger:generate')->assertSuccessful();

        $this->assertJsonFileEqualsJsonFile("{$directory}/api-docs.json", storage_path('api-docs/api-docs.json'), 'Run php artisan l5-swagger:generate.');
    }

    public function test_the_front_end_tests_use_the_real_routes(): void
    {
        $file = base_path('tests/js/support/routes.json');

        // Local storage adds its routes in some environments only.
        $this->assertSame(
            Arr::except((new Ziggy)->toArray()['routes'], ['storage.local', 'storage.local.upload']),
            json_decode((string) file_get_contents($file), true),
            "Update {$file}.",
        );
    }

    public function test_reading(): void
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('nora.jpg')->store('stars', 'public');
        $star = Star::factory()->published()->create(['image' => $image, 'description_fr' => null]);
        Star::factory()->published()->create();

        $this->contract->assertAnswer($this->getJson(self::STARS), 'GET', self::STARS, 200);
        $this->contract->assertAnswer($this->getJson(self::STARS.'?sort=random'), 'GET', self::STARS, 422);
        $this->contract->assertAnswer($this->getJson($this->url($star)), 'GET', self::STAR, 200);
        $this->contract->assertAnswer($this->getJson($this->url(Star::factory()->create())), 'GET', self::STAR, 404);
    }

    public function test_writing(): void
    {
        Sanctum::actingAs(User::factory()->editor()->create());

        $created = $this->postJson(self::STARS, self::VALID);
        $this->contract->assertAnswer($created, 'POST', self::STARS, 201);
        $url = self::STARS.'/'.$created->json('slug');

        $this->contract->assertAnswer($this->postJson(self::STARS), 'POST', self::STARS, 422);
        $this->contract->assertAnswer($this->putJson($url, self::VALID), 'PUT', self::STAR, 200);
        $this->contract->assertAnswer($this->putJson($url), 'PUT', self::STAR, 422);
        $this->contract->assertAnswer($this->patchJson("{$url}/status", ['status' => 'published']), 'PATCH', self::STATUS, 200);
        $this->contract->assertAnswer($this->patchJson("{$url}/status", ['status' => 'in_review']), 'PATCH', self::STATUS, 409);
        $this->contract->assertAnswer($this->patchJson("{$url}/status", ['status' => 'lost']), 'PATCH', self::STATUS, 422);
        $this->contract->assertAnswer($this->deleteJson($url), 'DELETE', self::STAR, 204);
    }

    public function test_refusals(): void
    {
        $url = $this->url(Star::factory()->create());

        $this->contract->assertAnswer($this->postJson(self::STARS, self::VALID), 'POST', self::STARS, 401);
        $this->contract->assertAnswer($this->putJson($url, self::VALID), 'PUT', self::STAR, 401);
        $this->contract->assertAnswer($this->deleteJson($url), 'DELETE', self::STAR, 401);

        Sanctum::actingAs(User::factory()->create());

        $this->contract->assertAnswer($this->putJson($url, self::VALID), 'PUT', self::STAR, 403);
        $this->contract->assertAnswer($this->deleteJson($url), 'DELETE', self::STAR, 403);
        $this->contract->assertAnswer($this->patchJson("{$url}/status", ['status' => 'in_review']), 'PATCH', self::STATUS, 403);
    }

    public function test_limits(): void
    {
        config(['stars.mutation_rate_limits.per_user' => 1]);
        Sanctum::actingAs(User::factory()->create());
        $url = $this->url(Star::factory()->create());
        $this->postJson(self::STARS, self::VALID)->assertCreated();

        $this->contract->assertAnswer($this->postJson(self::STARS, self::VALID), 'POST', self::STARS, 429);
        $this->contract->assertAnswer($this->putJson($url, self::VALID), 'PUT', self::STAR, 429);
        $this->contract->assertAnswer($this->deleteJson($url), 'DELETE', self::STAR, 429);
        $this->contract->assertAnswer($this->patchJson("{$url}/status", ['status' => 'draft']), 'PATCH', self::STATUS, 429);
    }

    public function test_tokens(): void
    {
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'password', 'device_name' => 'Laptop'];

        $created = $this->postJson(self::TOKENS, $credentials);
        $this->contract->assertAnswer($created, 'POST', self::TOKENS, 201);
        $this->contract->assertAnswer($this->postJson(self::TOKENS, [...$credentials, 'password' => 'wrong']), 'POST', self::TOKENS, 422);
        foreach (range(1, 4) as $attempt) {
            $this->postJson(self::TOKENS, $credentials);
        }
        $this->contract->assertAnswer($this->postJson(self::TOKENS, $credentials), 'POST', self::TOKENS, 429);
        $this->contract->assertAnswer(
            $this->withToken($created->json('token'))->deleteJson(self::TOKENS.'/current'),
            'DELETE',
            self::TOKENS.'/current',
            204,
        );
    }

    private function url(Star $star): string
    {
        return self::STARS.'/'.$star->slug;
    }
}

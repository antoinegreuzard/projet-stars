<?php

namespace Tests\Feature;

use App\Models\Star;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ServerRenderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.ensure_bundle_exists' => false]);
    }

    public function test_the_server_draws_the_public_pages(): void
    {
        Http::fake(['*/render' => Http::response(['head' => ['<title>Drawn</title>'], 'body' => '<p>By the server</p>'])]);
        $star = Star::factory()->published()->create();

        foreach (['/', "/stars/{$star->slug}"] as $address) {
            $html = (string) $this->get($address)->assertOk()->assertSee('By the server')->getContent();
            $this->assertSame(1, substr_count($html, '<title'));
        }
    }

    public function test_the_browser_draws_the_pages_with_private_forms(): void
    {
        Http::fake();

        $this->get('/login')->assertOk()->assertSee('<title inertia>', false);
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk();

        Http::assertNothingSent();
    }

    public function test_the_browser_draws_the_page_when_the_server_cannot(): void
    {
        Http::fake(fn () => throw new ConnectionException('Stopped'));

        $this->get('/')->assertOk()->assertSee('<title inertia>', false)->assertSee('first-load');
    }
}

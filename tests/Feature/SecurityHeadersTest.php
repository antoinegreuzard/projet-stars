<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('regression')]
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('addresses')]
    public function test_every_answer_has_the_security_headers(string $address): void
    {
        $this->get($address)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    #[DataProvider('pages')]
    public function test_only_the_scripts_of_the_page_may_run(string $address, int $count): void
    {
        $answer = $this->get($address)->assertOk();
        $policy = (string) $answer->headers->get('Content-Security-Policy');

        $this->assertSame(1, preg_match("/script-src 'self' 'nonce-(\w{40})'/", $policy, $match));
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);

        $html = (string) $answer->getContent();
        preg_match_all('/<script(?![^>]*application\/json)[^>]*>/', $html, $scripts);
        $this->assertCount($count, $scripts[0]);

        foreach ($scripts[0] as $script) {
            $this->assertStringContainsString("nonce=\"{$match[1]}\"", $script);
        }
    }

    public function test_production_asks_browsers_to_stay_on_https(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get('https://localhost/up')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/up')->assertHeaderMissing('Strict-Transport-Security');
    }

    /**
     * @return list<array{string}>
     */
    public static function addresses(): array
    {
        return [['/'], ['/login'], ['/unknown'], ['/api/v1/stars'], ['/up']];
    }

    /**
     * The tests leave out the scripts of Vite, so only those written in the views remain.
     *
     * @return list<array{string, int}>
     */
    public static function pages(): array
    {
        return [['/', 0], ['/login', 0], ['/api/documentation', 3]];
    }
}

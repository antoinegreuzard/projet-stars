<?php

namespace Tests\Contract;

use DateTimeImmutable;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use RuntimeException;

/**
 * Compares answers of the API with its published documentation.
 */
final class ApiContract
{
    /**
     * @param  array<string, mixed>  $documentation
     */
    public function __construct(private array $documentation) {}

    public static function published(): self
    {
        return new self(json_decode((string) file_get_contents(storage_path('api-docs/api-docs.json')), true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * @return list<string>
     */
    public function operations(): array
    {
        $operations = [];

        foreach ($this->documentation['paths'] as $path => $methods) {
            foreach (array_keys($methods) as $method) {
                $operations[] = strtoupper($method).' '.$path;
            }
        }

        sort($operations);

        return $operations;
    }

    public function assertAnswer(TestResponse $response, string $method, string $path, int $status): void
    {
        $response->assertStatus($status);
        $documented = $this->documentation['paths'][$path][strtolower($method)]['responses'][$status] ?? null;
        Assert::assertNotNull($documented, "{$method} {$path} does not document the status {$status}.");

        if (isset($documented['content'])) {
            $this->assertMatches($documented['content']['application/json']['schema'], $response->json(), "{$method} {$path}");
        } elseif ($status >= 400) {
            Assert::assertIsString($response->json('message'), "{$method} {$path} gives no message with the status {$status}.");
        } else {
            $response->assertNoContent($status);
        }
    }

    /**
     * Fields must be the documented ones, all of them and nothing else.
     *
     * @param  array<string, mixed>  $schema
     */
    private function assertMatches(array $schema, mixed $value, string $at): void
    {
        if (isset($schema['$ref'])) {
            $schema = Arr::get($this->documentation, str_replace(['#/', '/'], ['', '.'], $schema['$ref']));
        }

        if ($value === null) {
            Assert::assertTrue($schema['nullable'] ?? false, "{$at} is null.");

            return;
        }

        match ($schema['type']) {
            'object' => Assert::assertIsArray($value, $at),
            'array' => Assert::assertIsList($value, $at),
            'string' => Assert::assertIsString($value, $at),
            'integer' => Assert::assertIsInt($value, $at),
            default => throw new RuntimeException("{$at} has a type that this test does not know: {$schema['type']}."),
        };

        if (isset($schema['enum'])) {
            Assert::assertContains($value, $schema['enum'], $at);
        }

        match ($schema['format'] ?? null) {
            'date-time' => Assert::assertNotFalse(DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.up', $value), "{$at} is not a date: {$value}"),
            'uri' => Assert::assertNotFalse(filter_var($value, FILTER_VALIDATE_URL), "{$at} is not an address: {$value}"),
            default => null,
        };

        if (isset($schema['properties'])) {
            Assert::assertSame([], array_diff(array_keys($schema['properties']), array_keys($value)), "{$at} lacks documented fields.");
            Assert::assertSame([], array_diff(array_keys($value), array_keys($schema['properties'])), "{$at} has undocumented fields.");

            foreach ($schema['properties'] as $name => $property) {
                $this->assertMatches($property, $value[$name], "{$at} {$name}");
            }
        }

        foreach (isset($schema['items']) ? $value : [] as $index => $item) {
            $this->assertMatches($schema['items'], $item, "{$at} {$index}");
        }
    }
}

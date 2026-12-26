<?php

namespace Tests\Unit;

use App\Enums\StarStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StarStatusTest extends TestCase
{
    #[DataProvider('transitions')]
    public function test_the_workflow(StarStatus $from, StarStatus $to, bool $allowed): void
    {
        $this->assertSame($allowed, $from->canBecome($to));
    }

    /**
     * @return list<array{StarStatus, StarStatus, bool}>
     */
    public static function transitions(): array
    {
        return [
            [StarStatus::Draft, StarStatus::InReview, true],
            [StarStatus::Draft, StarStatus::Published, true],
            [StarStatus::Draft, StarStatus::Draft, false],
            [StarStatus::InReview, StarStatus::Draft, true],
            [StarStatus::InReview, StarStatus::Published, true],
            [StarStatus::Published, StarStatus::Draft, true],
            [StarStatus::Published, StarStatus::InReview, false],
            [StarStatus::Published, StarStatus::Published, false],
        ];
    }
}

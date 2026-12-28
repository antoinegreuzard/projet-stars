<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

#[Group('regression')]
class DatabaseServerTest extends TestCase
{
    /**
     * In a time zone with a summer time, MySQL refuses the dates of the hour that is skipped in spring.
     */
    #[TestWith(['mysql'])]
    #[TestWith(['mariadb'])]
    public function test_the_time_zone_of_the_server_does_not_matter(string $connection): void
    {
        $this->assertSame('+00:00', config("database.connections.{$connection}.timezone"));

        if (DB::getDriverName() === $connection) {
            $this->assertSame('+00:00', DB::scalar('select @@session.time_zone'));
        }
    }
}

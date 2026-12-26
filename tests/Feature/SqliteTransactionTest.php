<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class SqliteTransactionTest extends TestCase
{
    /**
     * The API answered 500, "database is locked", when requests came together:
     * a transaction reserved the database at its first write, too late to wait for its turn.
     */
    #[Group('regression')]
    public function test_a_transaction_reserves_the_database_from_its_start(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'stars');
        $settings = [...config()->array('database.connections.sqlite'), 'database' => $file];
        config()->set('database.connections.first', $settings);
        config()->set('database.connections.second', [...$settings, 'busy_timeout' => 1]);

        try {
            DB::connection('first')->beginTransaction();

            $this->expectException(QueryException::class);
            $this->expectExceptionMessage('database is locked');
            DB::connection('second')->statement('create table notes (id integer)');
        } finally {
            DB::connection('first')->rollBack();
            DB::purge('first');
            DB::purge('second');
            unlink($file);
        }
    }
}

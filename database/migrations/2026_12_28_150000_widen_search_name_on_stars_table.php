<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Without its accents, a Korean syllable becomes up to three letters: two names of 255 characters need 1,531.
     */
    public function up(): void
    {
        $this->resize(1600);
    }

    public function down(): void
    {
        $this->resize(512);
    }

    private function resize(int $length): void
    {
        // SQLite has no maximum length, and would copy the whole table.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('stars', function (Blueprint $table) use ($length): void {
            $table->string('search_name', $length)->default('')->change();
        });
    }
};

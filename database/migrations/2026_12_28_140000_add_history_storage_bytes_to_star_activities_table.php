<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('star_activities', function (Blueprint $table): void {
            $table->unsignedInteger('field_changes_bytes')->default(0)->after('field_changes');
            // Every edit adds up the sizes: without it, the database would read all the texts again.
            $table->index(['field_changes_bytes', 'star_id']);
        });

        DB::table('star_activities')
            ->whereNotNull('field_changes')
            ->select(['id', 'field_changes'])
            ->lazyById(100)
            ->each(function (object $activity): void {
                $json = is_string($activity->field_changes)
                    ? $activity->field_changes
                    : json_encode($activity->field_changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

                DB::table('star_activities')->where('id', $activity->id)->update([
                    'field_changes_bytes' => strlen($json),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('star_activities', function (Blueprint $table): void {
            $table->dropIndex(['field_changes_bytes', 'star_id']);
            $table->dropColumn('field_changes_bytes');
        });
    }
};

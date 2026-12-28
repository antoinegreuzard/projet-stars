<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stars', function (Blueprint $table): void {
            $table->timestamp('scheduled_for')->nullable()->index();
            $table->foreignId('scheduled_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // The previous code cannot read these types.
        DB::table('star_activities')->whereIn('type', ['scheduled', 'rescheduled', 'schedule_cancelled'])->delete();

        Schema::table('stars', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('scheduled_by');
            $table->dropIndex(['scheduled_for']);
            $table->dropColumn('scheduled_for');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('star_activities', function (Blueprint $table): void {
            $table->json('field_changes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('star_activities', function (Blueprint $table): void {
            $table->dropColumn('field_changes');
        });
    }
};

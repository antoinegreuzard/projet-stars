<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stars', function (Blueprint $table): void {
            $table->unsignedBigInteger('image_bytes')->default(0)->after('image');
        });

        DB::table('stars')->whereNotNull('image')->orderBy('id')->each(function (object $star): void {
            if (Str::isUrl($star->image) || ! Storage::disk('public')->exists($star->image)) {
                return;
            }

            DB::table('stars')->where('id', $star->id)->update([
                'image_bytes' => Storage::disk('public')->size($star->image),
            ]);
        });

        Schema::create('star_quota_locks', function (Blueprint $table): void {
            $table->string('name')->primary();
        });

        DB::table('star_quota_locks')->insert(['name' => 'storage']);
    }

    public function down(): void
    {
        Schema::dropIfExists('star_quota_locks');

        Schema::table('stars', function (Blueprint $table): void {
            $table->dropColumn('image_bytes');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stars', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug')->nullable()->unique();
            $table->string('category')->default('other')->index();
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->index(['status', 'name']);
        });

        // Existing profiles were all public: they stay online.
        DB::table('stars')->orderBy('id')->each(function (object $star): void {
            DB::table('stars')->where('id', $star->id)->update([
                'slug' => Str::limit(Str::slug("{$star->first_name} {$star->name}"), 230, '').'-'.$star->id,
                'status' => 'published',
                'published_at' => $star->created_at ?? now(),
                'image' => $this->withoutHost($star->image),
            ]);
        });

        Schema::table('stars', function (Blueprint $table): void {
            $table->string('slug')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('stars', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropIndex(['status', 'name']);
            $table->dropIndex(['category']);
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'category', 'status', 'published_at']);
        });
    }

    /**
     * Uploaded portraits used to be saved with the full URL. Only their path is kept now.
     */
    private function withoutHost(?string $image): ?string
    {
        return $image !== null && str_contains($image, '/storage/stars/')
            ? Str::after($image, '/storage/')
            : $image;
    }
};

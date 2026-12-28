<?php

use App\Support\SearchText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stars', function (Blueprint $table): void {
            // The normalized form can be longer than the biographies, and MySQL limits a "text" to 64 KB.
            $table->mediumText('search_text')->nullable();
        });

        // The names too: their apostrophes now have a single form.
        DB::table('stars')->orderBy('id')->each(function (object $star): void {
            DB::table('stars')->where('id', $star->id)->update([
                'search_name' => SearchText::normalize("{$star->first_name} {$star->name}"),
                'search_text' => SearchText::ofBiographies($star->description, $star->description_fr),
            ]);
        }, 100);
    }

    public function down(): void
    {
        Schema::table('stars', function (Blueprint $table): void {
            $table->dropColumn('search_text');
        });
    }
};

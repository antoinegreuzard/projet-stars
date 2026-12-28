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
            $table->string('search_name', 512)->default('');
        });

        DB::table('stars')->orderBy('id')->each(function (object $star): void {
            DB::table('stars')->where('id', $star->id)->update([
                'search_name' => SearchText::normalize("{$star->first_name} {$star->name}"),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('stars', function (Blueprint $table): void {
            $table->dropColumn('search_name');
        });
    }
};

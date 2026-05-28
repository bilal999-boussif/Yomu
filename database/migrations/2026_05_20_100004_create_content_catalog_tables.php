<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manga_catalog', function (Blueprint $table) {
            $table->string('manga_id', 64)->primary();
            $table->string('title');
            $table->string('cover_url')->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->boolean('is_blocked')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('featured_order')->default(0);
            $table->timestamps();
        });

        Schema::create('anime_catalog', function (Blueprint $table) {
            $table->unsignedInteger('anime_mal_id')->primary();
            $table->string('title');
            $table->string('cover_url')->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->boolean('is_blocked')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('featured_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anime_catalog');
        Schema::dropIfExists('manga_catalog');
    }
};

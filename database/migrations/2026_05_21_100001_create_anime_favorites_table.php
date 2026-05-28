<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anime_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('anime_mal_id');
            $table->string('title');
            $table->string('cover_url', 512)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'anime_mal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anime_favorites');
    }
};

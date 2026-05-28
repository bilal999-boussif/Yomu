<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recently_viewed_anime', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('anime_mal_id');
            $table->unsignedInteger('episode_number');
            $table->string('title');
            $table->string('episode_title')->nullable();
            $table->string('cover_url', 512)->nullable();
            $table->timestamp('viewed_at');
            $table->timestamps();
            $table->index(['user_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recently_viewed_anime');
    }
};

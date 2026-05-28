<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anime_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('anime_mal_id');
            $table->unsignedInteger('episode_number')->nullable();
            $table->string('title')->nullable();
            $table->string('cover_url')->nullable();
            $table->timestamp('viewed_at');
            $table->timestamps();

            $table->index(['anime_mal_id', 'viewed_at']);
            $table->index(['user_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anime_views');
    }
};

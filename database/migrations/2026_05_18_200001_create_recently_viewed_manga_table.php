<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recently_viewed_manga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('manga_id', 64);
            $table->string('chapter_id', 64)->nullable();
            $table->string('title');
            $table->string('cover_url', 512)->nullable();
            $table->string('chapter_label')->nullable();
            $table->timestamp('viewed_at');
            $table->timestamps();
            $table->index(['user_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recently_viewed_manga');
    }
};

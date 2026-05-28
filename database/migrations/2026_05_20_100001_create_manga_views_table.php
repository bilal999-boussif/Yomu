<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manga_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('manga_id', 64);
            $table->string('chapter_id', 64)->nullable();
            $table->string('title')->nullable();
            $table->string('cover_url')->nullable();
            $table->timestamp('viewed_at');
            $table->timestamps();

            $table->index(['manga_id', 'viewed_at']);
            $table->index(['user_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manga_views');
    }
};

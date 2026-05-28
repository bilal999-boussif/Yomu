<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_reading_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('manga_id', 64);
            $table->string('chapter_id', 64)->nullable();
            $table->string('manga_title');
            $table->string('manga_cover', 512)->nullable();
            $table->string('chapter_number')->nullable();
            $table->timestamp('read_at');
            $table->timestamps();

            $table->unique(['user_id', 'manga_id']);
            $table->index(['user_id', 'read_at']);
        });

        if (Schema::hasTable('recently_viewed_manga')) {
            $seen = [];
            $now = now();

            foreach (DB::table('recently_viewed_manga')->orderByDesc('viewed_at')->get() as $row) {
                $key = $row->user_id.'|'.$row->manga_id;

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                DB::table('user_reading_history')->insert([
                    'user_id' => $row->user_id,
                    'manga_id' => $row->manga_id,
                    'chapter_id' => $row->chapter_id,
                    'manga_title' => $row->title,
                    'manga_cover' => $row->cover_url,
                    'chapter_number' => $row->chapter_label,
                    'read_at' => $row->viewed_at ?? $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_reading_history');
    }
};

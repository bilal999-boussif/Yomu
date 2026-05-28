<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserReadingHistory extends Model
{
    protected $table = 'user_reading_history';

    protected $fillable = [
        'user_id',
        'manga_id',
        'chapter_id',
        'manga_title',
        'manga_cover',
        'chapter_number',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasValidChapterId(): bool
    {
        return is_string($this->chapter_id)
            && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $this->chapter_id) === 1;
    }

    public function continueUrl(): string
    {
        if ($this->hasValidChapterId()) {
            return route('manga.chapter', [
                'id' => $this->manga_id,
                'chapterId' => $this->chapter_id,
            ]);
        }

        return route('manga.show', $this->manga_id);
    }

    public function chapterDisplayLabel(): ?string
    {
        if ($this->chapter_number === null || $this->chapter_number === '') {
            return null;
        }

        if (preg_match('/^chapter\s+/i', $this->chapter_number)) {
            return $this->chapter_number;
        }

        return 'Chapter '.$this->chapter_number;
    }
}

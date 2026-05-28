<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecentlyViewedManga extends Model
{
    protected $table = 'recently_viewed_manga';

    protected $fillable = [
        'user_id',
        'manga_id',
        'chapter_id',
        'title',
        'cover_url',
        'chapter_label',
        'viewed_at',
    ];

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

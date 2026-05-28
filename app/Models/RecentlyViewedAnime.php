<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecentlyViewedAnime extends Model
{
    protected $table = 'recently_viewed_anime';

    protected $fillable = [
        'user_id',
        'anime_mal_id',
        'episode_number',
        'title',
        'episode_title',
        'cover_url',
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

    public function continueUrl(): string
    {
        return route('anime.watch', [
            'id' => $this->anime_mal_id,
            'episode' => $this->episode_number,
        ]);
    }

    public function episodeDisplayLabel(): string
    {
        if ($this->episode_title) {
            return $this->episode_title;
        }

        return 'Episode '.$this->episode_number;
    }
}

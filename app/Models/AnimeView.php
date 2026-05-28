<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimeView extends Model
{
    protected $fillable = [
        'user_id',
        'anime_mal_id',
        'episode_number',
        'title',
        'cover_url',
        'viewed_at',
    ];

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
            'anime_mal_id' => 'integer',
            'episode_number' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

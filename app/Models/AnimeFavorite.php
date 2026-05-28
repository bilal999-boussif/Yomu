<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimeFavorite extends Model
{
    protected $fillable = [
        'user_id',
        'anime_mal_id',
        'title',
        'cover_url',
    ];

    protected function casts(): array
    {
        return [
            'anime_mal_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LikedSong extends Model
{
    protected $fillable = [
        'user_id', 'song_id', 'title', 'artist', 'album', 'duration', 'image_url',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toPlayerArray(): array
    {
        return [
            'id' => $this->song_id,
            'title' => $this->title,
            'artist' => $this->artist ?? 'Unknown',
            'album' => $this->album ?? 'BMusic',
            'duration' => $this->duration,
            'duration_formatted' => $this->formatDuration($this->duration),
            'image_url' => $this->image_url,
            'media_url' => null,
        ];
    }

    protected function formatDuration(int $seconds): string
    {
        $m = (int) floor($seconds / 60);
        $s = $seconds % 60;

        return sprintf('%d:%02d', $m, $s);
    }
}

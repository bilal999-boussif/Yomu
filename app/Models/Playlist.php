<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Playlist extends Model
{
    protected $fillable = ['user_id', 'name', 'description', 'cover_url'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function songs(): HasMany
    {
        return $this->hasMany(PlaylistSong::class)->orderBy('position');
    }

    public function totalDuration(): int
    {
        return (int) $this->songs->sum('duration');
    }

    public function formattedDuration(): string
    {
        $seconds = $this->totalDuration();
        $h = (int) floor($seconds / 3600);
        $m = intdiv($seconds % 3600, 60);

        if ($h > 0) {
            return sprintf('%d hr %d min', $h, $m);
        }

        return sprintf('%d min', max(1, $m));
    }
}

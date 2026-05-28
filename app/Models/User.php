<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'is_blocked',
        'last_login_at',
        'profile_picture',
        'profile_photo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isBlocked(): bool
    {
        if (($this->status ?? 'active') === 'blocked') {
            return true;
        }

        return (bool) ($this->is_blocked ?? false);
    }

    public function statusLabel(): string
    {
        return $this->isBlocked() ? 'Blocked' : 'Active';
    }

    public function mangaFavorites(): HasMany
    {
        return $this->hasMany(MangaFavorite::class);
    }

    /** @alias mangaFavorites */
    public function favoriteManga(): HasMany
    {
        return $this->mangaFavorites();
    }

    public function animeFavorites(): HasMany
    {
        return $this->hasMany(AnimeFavorite::class);
    }

    /** @alias animeFavorites */
    public function favoriteAnime(): HasMany
    {
        return $this->animeFavorites();
    }

    public function recentlyViewedManga(): HasMany
    {
        return $this->hasMany(RecentlyViewedManga::class);
    }

    public function readingHistory(): HasMany
    {
        return $this->hasMany(UserReadingHistory::class);
    }

    public function recentlyViewedAnime(): HasMany
    {
        return $this->hasMany(RecentlyViewedAnime::class);
    }

    public function activity(): HasOne
    {
        return $this->hasOne(UserActivity::class);
    }

    public function mangaViews(): HasMany
    {
        return $this->hasMany(MangaView::class);
    }

    public function animeViews(): HasMany
    {
        return $this->hasMany(AnimeView::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }
}

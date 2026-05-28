<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnimeCatalog extends Model
{
    protected $table = 'anime_catalog';

    protected $primaryKey = 'anime_mal_id';

    public $incrementing = false;

    protected $fillable = [
        'anime_mal_id',
        'title',
        'cover_url',
        'view_count',
        'is_blocked',
        'is_featured',
        'featured_order',
    ];

    protected function casts(): array
    {
        return [
            'anime_mal_id' => 'integer',
            'view_count' => 'integer',
            'is_blocked' => 'boolean',
            'is_featured' => 'boolean',
            'featured_order' => 'integer',
        ];
    }
}

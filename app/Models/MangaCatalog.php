<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MangaCatalog extends Model
{
    protected $table = 'manga_catalog';

    protected $primaryKey = 'manga_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'manga_id',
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
            'view_count' => 'integer',
            'is_blocked' => 'boolean',
            'is_featured' => 'boolean',
            'featured_order' => 'integer',
        ];
    }
}

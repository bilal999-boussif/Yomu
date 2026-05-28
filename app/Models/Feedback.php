<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_READ = 'read';

    public const STATUS_RESOLVED = 'resolved';

    protected $table = 'feedback';

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'subject',
        'message',
        'rating',
        'status',
        'admin_reply',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_READ => 'Read',
            self::STATUS_RESOLVED => 'Resolved',
            default => 'Pending',
        };
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}

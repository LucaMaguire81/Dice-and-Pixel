<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    public const MAX_CONTENT_LENGTH = 500;

    // A5/A6 schema uses a singular table name and only a `date` column.
    protected $table = 'comment';

    public $timestamps = false;

    protected $fillable = [
        'content',
        'date',
        'campaign_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    /**
     * US25: the user who wrote the comment.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

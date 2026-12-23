<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignUpdate extends Model
{
    public const MAX_TITLE_LENGTH = 150;

    public const MAX_CONTENT_LENGTH = 2000;

    // A5/A6 schema uses singular table name and 'date' with DEFAULT now() instead of created_at/updated_at
    protected $table = 'campaign_update';

    public $timestamps = false;

    protected $fillable = [
        'title',
        'content',
        'date',
        'campaign_id',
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
}

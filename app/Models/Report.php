<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    public const MIN_REASON_LENGTH = 10;

    public const MAX_REASON_LENGTH = 500;

    // A5/A6 schema uses a singular table name and only a `date` column.
    protected $table = 'report';

    public $timestamps = false;

    protected $fillable = [
        'reason',
        'date',
        'status',
        'campaign_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
        ];
    }

    /**
     * Campaign that was reported.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    /**
     * User who submitted the report.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

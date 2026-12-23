<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Contribution extends Model
{
    public const MIN_PLATFORM_DONATION_AMOUNT = 0.50;

    public const MAX_MONETARY_AMOUNT = 100000;

    // A5/A6 schema uses a singular table name and only a `date` column.
    protected $table = 'contribution';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'campaign_id',
        'date',
        'is_valid',
        'is_anonymous',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'is_valid' => 'boolean',
            'is_anonymous' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    /**
     * Monetary details share the contribution id (table inheritance in the A6 schema).
     */
    public function monetaryContribution(): HasOne
    {
        return $this->hasOne(MonetaryContribution::class, 'id', 'id');
    }

    /**
     * Non-monetary details share the contribution id (table inheritance in the A6 schema).
     */
    public function nonMonetaryContribution(): HasOne
    {
        return $this->hasOne(NonMonetaryContribution::class, 'id', 'id');
    }

    public function isMonetary(): bool
    {
        return $this->monetaryContribution !== null;
    }

    /**
     * Human readable label for the contribution type.
     */
    public function typeLabel(): string
    {
        if ($this->isMonetary()) {
            return 'Monetary';
        }

        return match ($this->nonMonetaryContribution?->type) {
            'like' => 'Like',
            'socialSupport' => 'Social support',
            default => 'Support',
        };
    }

    /**
     * Formatted monetary amount, or null for likes and social support.
     */
    public function amountLabel(): ?string
    {
        if (! $this->isMonetary()) {
            return null;
        }

        return number_format((float) $this->monetaryContribution->amount, 2).' EUR';
    }
}

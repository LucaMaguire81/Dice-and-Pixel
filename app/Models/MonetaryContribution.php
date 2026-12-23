<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonetaryContribution extends Model
{
    protected $table = 'monetary_contribution';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'amount',
        'stripe_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }
}

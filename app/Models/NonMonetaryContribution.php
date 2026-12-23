<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NonMonetaryContribution extends Model
{
    protected $table = 'non_monetary_contribution';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'type',
    ];
}

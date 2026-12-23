<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * US07: a request from a suspended or banned user to unblock their account.
 */
class AccountAppeal extends Model
{
    /** Maximum length accepted for the appeal message. */
    public const MAX_MESSAGE_LENGTH = 2000;

    /** Maximum length accepted for the administrator's decision reason. */
    public const MAX_DECISION_REASON_LENGTH = 500;

    /** Appeal states, matching the appeal_status enum in the A6 schema. */
    public const STATUSES = ['pending', 'accepted', 'rejected'];

    // The A6 schema names the table in the singular and manages created_at itself.
    protected $table = 'account_appeal';

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'message',
        'status',
        'created_at',
        'reviewed_by',
        'reviewed_at',
        'decision_reason',
    ];

    /**
     * The attributes that should be cast to a specific type.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Account that submitted the appeal.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Administrator who reviewed the appeal.
     *
     * Administrator ids reference the users table, so the reviewer is a User.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

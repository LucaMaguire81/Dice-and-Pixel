<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    public const MAX_NAME_LENGTH = 100;

    public const MAX_EMAIL_LENGTH = 250;

    public const MAX_PASSWORD_LENGTH = 128;

    public const MAX_CONTACT_DETAILS_LENGTH = 500;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // Disable default created_at and updated_at timestamps for this model.
    public $timestamps = false;

    /**
     * Per-request cache for isAdmin(), which is consulted by the navigation
     * menu and by the administration policies.
     */
    private ?bool $isAdminCache = null;

    /**
     * The attributes that are mass assignable.
     *
     * Only these fields may be filled using methods like create() or update().
     * This protects against mass-assignment vulnerabilities.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'photo',
        'contact_details',
        'equipped_platform_tier',
        'password_hash',
        'google_id',
        'status',
    ];

    /**
     * The attributes that should be hidden when serializing the model
     * (e.g., to arrays or JSON).
     *
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to a specific type.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'created_at' => 'datetime',
            'monthly_digest_enabled' => 'boolean',
            // Ensures the password is always hashed automatically when set.
            'password_hash' => 'hashed',
        ];
    }

    /**
     * The database column that stores the hashed password.
     *
     * The A6 schema uses `password_hash` instead of Laravel's default
     * `password` column, so the Auth facade must be told about it.
     */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    /**
     * US41 (R501): Whether this account is an active administrator.
     *
     * Administrators are represented by a row in the `administrator` table that
     * references the user id; a banned or suspended account never moderates.
     * The result is memoized because the flag is read on every rendered page
     * (navigation menu) and by the admin policies.
     */
    public function isAdmin(): bool
    {
        if ($this->isAdminCache !== null) {
            return $this->isAdminCache;
        }

        if (($this->status ?? 'active') !== 'active') {
            return $this->isAdminCache = false;
        }

        return $this->isAdminCache = DB::table('administrator')
            ->where('id', $this->id)
            ->exists();
    }

    // M03: Campaigns created by this user
    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class, 'user_id');
    }

    // US39: Campaigns where this user is a collaborator
    public function collaborativeCampaigns(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class, 'campaign_collaborator', 'user_id', 'campaign_id')
            ->withPivot('added_at');
    }

    // M04: Contributions made by this user
    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class, 'user_id');
    }

    // M04: Campaigns followed by this user
    public function follows(): HasMany
    {
        return $this->hasMany(Follow::class, 'user_id');
    }

    // US07: Suspension appeals submitted by this user
    public function accountAppeals(): HasMany
    {
        return $this->hasMany(AccountAppeal::class, 'user_id');
    }

    // US45: Notifications received by this user. Named after the app's own
    // `notification` table so it does not shadow Notifiable::notifications().
    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id')
            ->orderByDesc('date')
            ->orderByDesc('id');
    }

    /**
     * Count unread notifications for navbar badge rendering.
     */
    public function unreadNotificationsCount(): int
    {
        return (int) Notification::query()
            ->where('user_id', $this->id)
            ->where('is_read', false)
            ->count();
    }

    /**
     * US44: Bootstrap contextual class for the account status badge.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'active' => 'success',
            'suspended' => 'warning',
            'banned' => 'danger',
            default => 'secondary',
        };
    }

    /**
     * US44: a deleted account keeps its shared content under an anonymised
     * address, so the admin actions hide block, unblock and delete for it.
     */
    public function isAnonymised(): bool
    {
        return str_starts_with((string) $this->email, 'deleted-user-');
    }

    /**
     * US44: a non-active account can be unblocked only when it still has a way
     * to authenticate.
     */
    public function canBeUnblocked(): bool
    {
        return $this->status !== 'active'
            && ($this->password_hash || $this->google_id);
    }

    /**
     * Resolve the public URL for the user's profile photo, if set.
     */
    public function photoUrl(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        if (str_starts_with($this->photo, 'http://') || str_starts_with($this->photo, 'https://')) {
            return $this->photo;
        }

        return asset('storage/'.ltrim($this->photo, '/'));
    }
}

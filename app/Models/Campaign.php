<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Campaign extends Model
{
    public const MAX_TITLE_LENGTH = 120;

    public const MAX_DESCRIPTION_LENGTH = 3000;

    public const MAX_GOAL = 10000000;

    public const MAX_DEADLINE_YEARS = 2;

    public const DEADLINE_TIMEZONE = 'Europe/Lisbon';

    public const OPENING_FEE_RATE = 0.05;

    public const OPENING_FEE_MIN = 5.00;

    public const OPENING_FEE_MAX = 250.00;

    public const PLATFORM_DONATION_PRESETS = [5, 10, 25, 50];

    public const PLATFORM_MILESTONES = [
        [
            'tier' => 1,
            'slug' => 'spark',
            'icon' => 'bi-stars',
            'amount' => 50,
            'title' => 'Pixel Spark',
            'perk' => 'Soft violet-mint hero tint.',
        ],
        [
            'tier' => 2,
            'slug' => 'bronze',
            'icon' => 'bi-award',
            'amount' => 150,
            'title' => 'Bronze Frame',
            'perk' => 'Warm copper border & sheen.',
        ],
        [
            'tier' => 3,
            'slug' => 'emerald',
            'icon' => 'bi-brightness-high',
            'amount' => 350,
            'title' => 'Emerald Glow',
            'perk' => 'Vibrant emerald hero glow.',
        ],
        [
            'tier' => 4,
            'slug' => 'cobalt',
            'icon' => 'bi-gem',
            'amount' => 750,
            'title' => 'Cobalt Prism',
            'perk' => 'Electric sapphire prism frame.',
        ],
        [
            'tier' => 5,
            'slug' => 'amethyst',
            'icon' => 'bi-trophy',
            'amount' => 1500,
            'title' => 'Amethyst Crown',
            'perk' => 'Royal violet velvet gradient.',
        ],
        [
            'tier' => 6,
            'slug' => 'ruby',
            'icon' => 'bi-fire',
            'amount' => 3000,
            'title' => 'Crimson Forge',
            'perk' => 'Rich ruby-amber ember finish.',
        ],
        [
            'tier' => 7,
            'slug' => 'gold',
            'icon' => 'bi-sun',
            'amount' => 5000,
            'title' => 'Solar Gold',
            'perk' => 'Luminous golden trim & glow.',
        ],
        [
            'tier' => 8,
            'slug' => 'cyan',
            'icon' => 'bi-snow2',
            'amount' => 8500,
            'title' => 'Glacial Pulse',
            'perk' => 'Icy cyan-indigo prism aura.',
        ],
        [
            'tier' => 9,
            'slug' => 'nebula',
            'icon' => 'bi-magic',
            'amount' => 13500,
            'title' => 'Nebula Holo',
            'perk' => 'Cosmic dusk violet-cyan backdrop.',
        ],
        [
            'tier' => 10,
            'slug' => 'molten',
            'icon' => 'bi-stars',
            'amount' => 20000,
            'title' => 'Aurora Halo',
            'perk' => 'Emerald-cyan title, frosted stats & outer halo.',
        ],
        [
            'tier' => 11,
            'slug' => 'void',
            'icon' => 'bi-brightness-high-fill',
            'amount' => 32500,
            'title' => 'Supernova Halo',
            'perk' => 'Blazing ruby-gold title, fiery bar & outer halo.',
        ],
        [
            'tier' => 12,
            'slug' => 'mythic',
            'icon' => 'bi-diamond-fill',
            'amount' => 50000,
            'title' => 'Mythic Halo',
            'perk' => 'Jet-black obsidian hero & liquid 24k gold halo.',
        ],
    ];

    public const PLATFORM_PERSONAL_MILESTONES = [
        [
            'tier' => 1,
            'slug' => 'ember',
            'icon' => 'bi-fire',
            'amount' => 5,
            'title' => 'Ember Spark',
            'perk' => 'Warm copper panels, badge & tinted profile header.',
        ],
        [
            'tier' => 2,
            'slug' => 'sapphire',
            'icon' => 'bi-gem',
            'amount' => 25,
            'title' => 'Sapphire Knight',
            'perk' => 'Sapphire panels, avatar ring & profile skin switcher.',
        ],
        [
            'tier' => 3,
            'slug' => 'velvet',
            'icon' => 'bi-award-fill',
            'amount' => 75,
            'title' => 'Amethyst Noble',
            'perk' => 'Royal violet panels, avatar ring & profile banner.',
        ],
        [
            'tier' => 4,
            'slug' => 'auric',
            'icon' => 'bi-trophy-fill',
            'amount' => 200,
            'title' => 'Gilded Legend',
            'perk' => 'Golden buttons, gilded username, soft halo & gold-trimmed profile.',
        ],
        [
            'tier' => 5,
            'slug' => 'bloodmoon',
            'icon' => 'bi-droplet-fill',
            'amount' => 500,
            'title' => 'Bloodmoon Monarch',
            'perk' => 'Crimson halo, buttons, bloodmoon username & glowing profile cards.',
        ],
        [
            'tier' => 6,
            'slug' => 'celestial',
            'icon' => 'bi-diamond-fill',
            'amount' => 1000,
            'title' => 'Astral Sovereign',
            'perk' => 'Obsidian dark panels & banner, astral halo & full profile glow.',
        ],
    ];

    /**
     * PostgreSQL expression that turns a keyword into a prefix tsquery.
     *
     * plainto_tsquery('english', ...) applies the stemmer and drops stopwords
     * (e.g. "the moon" -> 'moon', "shatte" -> 'shatt'); the regexp then adds
     * the prefix operator to every lexeme ("moon" -> 'moon':*, so it matches
     * "moonlit"). This keeps stemming but also matches partial words typed in
     * the search box. Placeholders are filled with PDO bindings by the caller.
     */
    private const PREFIX_TSQUERY = "regexp_replace(plainto_tsquery('english', ?)::text, '''([^'']*)''', '''\\1'':*', 'g')::tsquery";

    // A5/A6 schema uses singular table name; created_at defaults to now() in PostgreSQL
    protected $table = 'campaign';

    public $timestamps = false;

    protected $fillable = [
        'title',
        'description',
        'goal',
        'deadline',
        'status',
        'is_opening_fee_paid',
        'category_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'goal' => 'decimal:2',
            'deadline' => 'datetime',
            'created_at' => 'datetime',
            'is_opening_fee_paid' => 'boolean',
            'is_platform_official' => 'boolean',
        ];
    }

    /**
     * US49: Fetch the singleton official Dice & Pixel platform support campaign.
     */
    public static function officialPlatformCampaign(): ?self
    {
        return self::query()->where('is_platform_official', true)->first();
    }

    /**
     * US49: Whether this campaign is the official site support campaign.
     */
    public function isOfficialPlatform(): bool
    {
        return (bool) $this->is_platform_official;
    }

    /**
     * US49: Compute the current visual milestone tier and progress for the unlimited platform fund.
     */
    public static function platformMilestoneState(float $raised): array
    {
        return self::buildMilestoneState(
            $raised,
            self::PLATFORM_MILESTONES,
            'starter',
            'Community Launch',
            'bi-flag'
        );
    }

    /**
     * US49: Compute the signed-in user's personal cosmetic milestone state,
     * applying their equipped badge/theme override when unlocked.
     */
    public static function platformPersonalMilestoneState(float $userDonated, ?string $equippedSlug = null): array
    {
        $state = self::buildMilestoneState(
            $userDonated,
            self::PLATFORM_PERSONAL_MILESTONES,
            'none',
            'New Supporter',
            'bi-person'
        );

        $unlockedMilestones = array_values(array_filter(
            $state['milestones'],
            static fn (array $milestone): bool => $milestone['unlocked']
        ));

        $state['unlockedTier'] = $state['tier'];
        $state['unlockedTierSlug'] = $state['tierSlug'];
        $state['unlockedTierLabel'] = $state['tierLabel'];
        $state['unlockedTierIcon'] = $state['tierIcon'];
        $state['unlockedMilestones'] = $unlockedMilestones;
        $state['equippedSlug'] = $equippedSlug;

        if ($equippedSlug === 'none') {
            $state['tier'] = 0;
            $state['tierSlug'] = 'none';
            $state['tierLabel'] = 'New Supporter';
            $state['tierIcon'] = 'bi-person';

            return $state;
        }

        if ($equippedSlug !== null && $equippedSlug !== '') {
            foreach ($unlockedMilestones as $milestone) {
                if ($milestone['slug'] === $equippedSlug) {
                    $state['tier'] = $milestone['tier'];
                    $state['tierSlug'] = $milestone['slug'];
                    $state['tierLabel'] = $milestone['title'];
                    $state['tierIcon'] = $milestone['icon'];
                    break;
                }
            }
        }

        return $state;
    }

    /**
     * Sum valid monetary donations contributed by a specific user to this campaign.
     */
    public function donatedAmountBy(?int $userId, bool $publicOnly = false): float
    {
        if ($userId === null) {
            return 0.0;
        }

        return (float) DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.campaign_id', $this->id)
            ->where('contribution.user_id', $userId)
            ->where('contribution.is_valid', true)
            ->when($publicOnly, fn ($query) => $query->where('contribution.is_anonymous', false))
            ->sum('monetary_contribution.amount');
    }

    /**
     * Shared tier progression calculator for both global and personal aesthetic milestones.
     *
     * @param  array<int, array{tier: int, slug: string, icon: string, amount: int, title: string, perk: string}>  $definitions
     */
    private static function buildMilestoneState(
        float $amount,
        array $definitions,
        string $baseSlug,
        string $baseLabel,
        string $baseIcon
    ): array {
        $currentTier = 0;
        $tierSlug = $baseSlug;
        $tierLabel = $baseLabel;
        $tierIcon = $baseIcon;
        $nextMilestone = null;

        foreach ($definitions as $milestone) {
            if ($amount >= $milestone['amount']) {
                $currentTier = $milestone['tier'];
                $tierSlug = $milestone['slug'];
                $tierLabel = $milestone['title'];
                $tierIcon = $milestone['icon'];
            } elseif ($nextMilestone === null) {
                $nextMilestone = $milestone;
            }
        }

        $allUnlocked = $nextMilestone === null;
        $progressPercent = $allUnlocked
            ? 100.0
            : round(min(100.0, max(0.0, ($amount / $nextMilestone['amount']) * 100)), 1);
        $remaining = $allUnlocked ? 0.0 : max(0.0, (float) $nextMilestone['amount'] - $amount);

        $milestones = array_map(
            fn (array $milestone): array => array_merge($milestone, [
                'unlocked' => $amount >= $milestone['amount'],
                'isNext' => $nextMilestone !== null && $nextMilestone['tier'] === $milestone['tier'],
            ]),
            $definitions
        );

        return [
            'tier' => $currentTier,
            'tierSlug' => $tierSlug,
            'tierLabel' => $tierLabel,
            'tierIcon' => $tierIcon,
            'totalTiers' => count($definitions),
            'nextMilestone' => $nextMilestone,
            'allUnlocked' => $allUnlocked,
            'progressPercent' => $progressPercent,
            'remaining' => $remaining,
            'milestones' => $milestones,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * US34: Progress updates posted by the campaign creator, ordered newest first.
     */
    public function updates(): HasMany
    {
        return $this->hasMany(CampaignUpdate::class, 'campaign_id')
            ->orderByDesc('date')
            ->orderByDesc('id');
    }

    /**
     * US22: Contributions made to this campaign, ordered newest first.
     */
    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class, 'campaign_id')
            ->orderByDesc('date')
            ->orderByDesc('id');
    }

    /**
     * US25: Comments posted on this campaign, ordered newest first.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'campaign_id')
            ->orderByDesc('date')
            ->orderByDesc('id');
    }

    /**
     * US35: Media assets (images, videos, and downloadable files) attached to this campaign.
     */
    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'campaign_id')
            ->orderBy('id');
    }

    public function follows(): HasMany
    {
        return $this->hasMany(Follow::class, 'campaign_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'campaign_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'campaign_id');
    }

    /**
     * US39: Co-creators collaborating on this campaign.
     */
    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'campaign_collaborator', 'campaign_id', 'user_id')
            ->withPivot('added_at')
            ->orderBy('users.name');
    }

    /**
     * US39: Whether the given user is a collaborator on this campaign.
     */
    public function isCollaborator(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->collaborators()->where('users.id', $user->id)->exists();
    }

    /**
     * US39: Whether the given user is either the primary creator or a collaborator.
     */
    public function isManagedBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->id === $this->user_id || $this->isCollaborator($user);
    }

    /**
     * Permanently delete this campaign after clearing dependent rows that lack ON DELETE CASCADE.
     */
    public function deleteWithDependents(): void
    {
        $this->collaborators()->detach();
        $this->follows()->delete();
        $this->notifications()->delete();
        $this->reports()->delete();
        $this->comments()->delete();
        $this->updates()->delete();
        $this->media()->delete();

        $this->delete();
    }

    /**
     * US32/US33: Whether the campaign has contributions; gates goal/deadline edits and delete-vs-archive.
     */
    public function hasContributions(): bool
    {
        return DB::table('contribution')
            ->where('campaign_id', $this->id)
            ->exists();
    }

    /**
     * Sum valid monetary contributions for this campaign, ignoring invalidated ones.
     */
    public function raisedAmount(): float
    {
        $total = DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.campaign_id', $this->id)
            ->where('contribution.is_valid', true)
            ->sum('monetary_contribution.amount');

        return (float) $total;
    }

    /**
     * US17: Funding progress as a percentage of the campaign goal, based on valid
     * monetary contributions. Overfunded campaigns report more than 100% so the
     * page can state the real progress; use fundingPercentageCapped() for the bar.
     */
    public function fundingPercentage(?float $raised = null): float
    {
        $goal = (float) $this->goal;

        if ($goal <= 0) {
            return 0.0;
        }

        $raised ??= $this->raisedAmount();

        return round(max(0.0, ($raised / $goal) * 100), 1);
    }

    /**
     * US17: Funding progress clamped to 0–100 for the progress bar width and for
     * the ARIA value (aria-valuenow must stay within aria-valuemin/aria-valuemax).
     */
    public function fundingPercentageCapped(?float $raised = null): float
    {
        return min(100.0, $this->fundingPercentage($raised));
    }

    /**
     * US50: Calculate the opening fee (5% of goal, clamped between 5.00 EUR and 250.00 EUR).
     */
    public static function calculateOpeningFee(float $goal): float
    {
        return round(min(self::OPENING_FEE_MAX, max(self::OPENING_FEE_MIN, $goal * self::OPENING_FEE_RATE)), 2);
    }

    /**
     * US50: Opening fee amount due for this campaign.
     */
    public function openingFeeAmount(): float
    {
        return self::calculateOpeningFee((float) $this->goal);
    }

    /**
     * US11: funding total used by the campaign cards. Queries that applied
     * withRaised() expose an aggregated `raised` column; everything else falls
     * back to the live sum of valid monetary contributions.
     */
    public function fundedAmount(): float
    {
        return (float) ($this->raised ?? $this->raisedAmount());
    }

    /** Convert the selected inclusive calendar day to the next Lisbon midnight in UTC. */
    public static function deadlineForDay(string $date): Carbon
    {
        return Carbon::parse($date, self::DEADLINE_TIMEZONE)
            ->setTimezone(self::DEADLINE_TIMEZONE)->startOfDay()->addDay()->utc();
    }

    /** Preserve legacy deadlines while displaying midnight deadlines as inclusive days. */
    public function lastSupportDate(): ?string
    {
        if ($this->deadline === null) {
            return null;
        }

        $local = $this->deadline->copy()->setTimezone(self::DEADLINE_TIMEZONE);

        return $local->isStartOfDay() ? $local->subDay()->toDateString() : $local->toDateString();
    }

    public function deadlineLabel(): string
    {
        if ($this->isOfficialPlatform()) {
            return 'Unlimited';
        }

        if ($this->deadline === null) {
            return 'No deadline';
        }

        $local = $this->deadline->copy()->setTimezone(self::DEADLINE_TIMEZONE);

        return $local->isStartOfDay()
            ? $this->lastSupportDate().' (until midnight, Lisbon)'
            : $local->format('Y-m-d H:i').' (Lisbon)';
    }

    public function fundingPeriodEnded(): bool
    {
        return in_array($this->status, ['successful', 'unsuccessful'], true)
            || ($this->is_opening_fee_paid && ! $this->isOfficialPlatform() && ! $this->deadline?->isFuture());
    }

    public function daysLeft(): int
    {
        if ($this->deadline === null || ! $this->deadline->isFuture()) {
            return 0;
        }

        $today = now(self::DEADLINE_TIMEZONE)->toDateString();
        $lastDay = $this->lastSupportDate();

        if ($lastDay < $today) {
            return 0;
        }

        return CarbonPeriod::create($today, '1 day', $lastDay)->count();
    }

    /**
     * Count valid monetary contributions backing this campaign.
     */
    public function backersCount(): int
    {
        return (int) DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.campaign_id', $this->id)
            ->where('contribution.is_valid', true)
            ->count();
    }

    /**
     * US49: Count distinct supporters (by user_id, plus any anonymized deleted-user rows)
     * so repeated donations from the same supporter do not inflate the supporter count.
     */
    public function uniqueSupportersCount(): int
    {
        $row = DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.campaign_id', $this->id)
            ->where('contribution.is_valid', true)
            ->selectRaw('COUNT(DISTINCT contribution.user_id) + COUNT(*) FILTER (WHERE contribution.user_id IS NULL) AS total')
            ->first();

        return (int) ($row->total ?? 0);
    }

    /**
     * Count valid non-monetary contributions for this campaign (optionally by type).
     */
    public function nonMonetaryCount(?string $type = null): int
    {
        $query = DB::table('contribution')
            ->join('non_monetary_contribution', 'non_monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.campaign_id', $this->id)
            ->where('contribution.is_valid', true);

        if ($type !== null) {
            $query->where('non_monetary_contribution.type', $type);
        }

        return (int) $query->count();
    }

    /**
     * US22: whether a user has already given this campaign a given non-monetary
     * support (like or socialSupport). One support of each type per user.
     */
    public function hasNonMonetaryFrom(?int $userId, string $type): bool
    {
        if ($userId === null) {
            return false;
        }

        return DB::table('contribution')
            ->join('non_monetary_contribution', 'non_monetary_contribution.id', '=', 'contribution.id')
            ->where('contribution.campaign_id', $this->id)
            ->where('contribution.user_id', $userId)
            ->where('non_monetary_contribution.type', $type)
            ->exists();
    }

    /**
     * Whether this campaign is active and before its deadline to accept contributions.
     */
    public function canAcceptContributions(): bool
    {
        return $this->status === 'active'
            && ($this->isOfficialPlatform() || ($this->deadline !== null && $this->deadline->isFuture()));
    }

    /**
     * Exclude the official platform support campaign from regular community game listings.
     */
    public function scopeCommunity(Builder $query): Builder
    {
        return $query->where('campaign.is_platform_official', false);
    }

    /**
     * Campaigns that are currently accepting contributions (open and not past the deadline).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('deadline', '>', now());
    }

    /**
     * US20: Latest active campaigns by creation date, newest first.
     */
    public function scopeRecent(Builder $query, int $limit = 6): Builder
    {
        return $query
            ->active()
            ->orderByDesc('campaign.created_at')
            ->orderByDesc('campaign.id')
            ->limit($limit);
    }

    /**
     * US20: Most popular active campaigns by number of backers, using the
     * amount raised and then the id as deterministic tie-breakers.
     */
    public function scopePopular(Builder $query, int $limit = 6): Builder
    {
        return $query
            ->active()
            ->withBackersCount()
            ->withRaised()
            ->orderByDesc('backers_count')
            ->orderByDesc('raised')
            ->orderByDesc('campaign.id')
            ->limit($limit);
    }

    /**
     * Add the total valid monetary amount raised as a `raised` attribute,
     * using a correlated subquery so a listing stays a single query (no N+1).
     */
    public function scopeWithRaised(Builder $query): Builder
    {
        $raised = DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->whereColumn('contribution.campaign_id', 'campaign.id')
            ->where('contribution.is_valid', true)
            ->selectRaw('coalesce(sum(monetary_contribution.amount), 0)');

        return $query->addSelect(['raised' => $raised]);
    }

    /**
     * Restrict results to publicly visible campaigns (exclude archived and suspended).
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('campaign.status', ['active', 'successful', 'unsuccessful']);
    }

    /**
     * US38: campaigns the given user participates in, i.e. those where the user
     * has at least one contribution (monetary or non-monetary).
     */
    public function scopeParticipatedBy(Builder $query, int $userId): Builder
    {
        return $query->whereHas('contributions', fn (Builder $inner) => $inner->where('user_id', $userId));
    }

    /**
     * Add 30-day activity counters (monetary contributions, non-monetary support,
     * comments, and updates) via correlated subqueries for the "Most active" sort.
     */
    public function scopeWithRecentActivityCounts(Builder $query, int $days = 30): Builder
    {
        $since = now()->subDays($days);

        $recentMonetary = DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->whereColumn('contribution.campaign_id', 'campaign.id')
            ->where('contribution.is_valid', true)
            ->where('contribution.date', '>=', $since)
            ->selectRaw('count(*)');

        $recentNonMonetary = DB::table('contribution')
            ->join('non_monetary_contribution', 'non_monetary_contribution.id', '=', 'contribution.id')
            ->whereColumn('contribution.campaign_id', 'campaign.id')
            ->where('contribution.is_valid', true)
            ->where('contribution.date', '>=', $since)
            ->selectRaw('count(*)');

        $recentComments = DB::table('comment')
            ->whereColumn('comment.campaign_id', 'campaign.id')
            ->where('comment.date', '>=', $since)
            ->selectRaw('count(*)');

        $recentUpdates = DB::table('campaign_update')
            ->whereColumn('campaign_update.campaign_id', 'campaign.id')
            ->where('campaign_update.date', '>=', $since)
            ->selectRaw('count(*)');

        return $query->addSelect([
            'recent_monetary_count' => $recentMonetary,
            'recent_non_monetary_count' => $recentNonMonetary,
            'recent_comments_count' => $recentComments,
            'recent_updates_count' => $recentUpdates,
        ]);
    }

    /**
     * Add the count of valid monetary contributions as `backers_count` without N+1 queries.
     */
    public function scopeWithBackersCount(Builder $query): Builder
    {
        $backers = DB::table('contribution')
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->whereColumn('contribution.campaign_id', 'campaign.id')
            ->where('contribution.is_valid', true)
            ->selectRaw('count(*)');

        return $query->addSelect(['backers_count' => $backers]);
    }

    /**
     * US18: Search campaigns using PostgreSQL full-text search, exact match, or advanced full-context search.
     */
    public function scopeSearch(Builder $query, ?string $term, string $mode = 'fulltext', ?string $creator = null): Builder
    {
        if (empty($query->getQuery()->columns)) {
            $query->select('campaign.*');
        }

        $term = trim((string) $term);

        if ($term !== '') {
            $pattern = '%'.addcslashes($term, '%_\\').'%';

            if ($mode === 'exact') {
                $query->where(function (Builder $q) use ($pattern): void {
                    $q->where('campaign.title', 'ILIKE', $pattern)
                        ->orWhere('campaign.description', 'ILIKE', $pattern);
                });
            } elseif ($mode === 'advanced') {
                $query->selectRaw("ts_rank(campaign.tsvectors, websearch_to_tsquery('english', ?)) AS search_rank", [$term])
                    ->where(function (Builder $q) use ($term, $pattern): void {
                        $q->whereRaw("campaign.tsvectors @@ websearch_to_tsquery('english', ?)", [$term])
                            ->orWhere('campaign.title', 'ILIKE', $pattern)
                            ->orWhere('campaign.description', 'ILIKE', $pattern)
                            ->orWhereHas('category', fn (Builder $cat) => $cat->where('name', 'ILIKE', $pattern))
                            ->orWhereHas('creator', fn (Builder $usr) => $usr->where('name', 'ILIKE', $pattern));
                    });
            } else {
                $query->selectRaw('ts_rank(campaign.tsvectors, '.self::PREFIX_TSQUERY.') AS search_rank', [$term])
                    ->whereRaw('campaign.tsvectors @@ '.self::PREFIX_TSQUERY, [$term]);
            }
        }

        $creatorTerm = trim((string) $creator);
        if ($creatorTerm !== '') {
            $creatorPattern = '%'.addcslashes($creatorTerm, '%_\\').'%';
            $query->whereHas('creator', fn (Builder $usr) => $usr->where('name', 'ILIKE', $creatorPattern));
        }

        return $query;
    }

    /**
     * Validate a deadline filter value (preset keyword or YYYY-MM-DD date).
     */
    public static function isValidDeadlineFilter(?string $deadline): bool
    {
        if ($deadline === null || $deadline === '') {
            return true;
        }

        if (in_array($deadline, ['open', '7days', '30days', 'ended'], true)) {
            return true;
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
            return false;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $deadline);

            return $parsed !== false && $parsed->format('Y-m-d') === $deadline;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * US19: Filter campaigns by category, status, and deadline.
     */
    public function scopeFilter(
        Builder $query,
        ?int $categoryId = null,
        ?string $status = null,
        ?string $deadline = null
    ): Builder {
        if ($categoryId !== null) {
            $query->where('campaign.category_id', $categoryId);
        }

        if ($status !== null && $status !== '') {
            $query->where('campaign.status', $status);
        }

        if ($deadline !== null && $deadline !== '') {
            match ($deadline) {
                'open' => $query->where('campaign.deadline', '>', now()),
                '7days' => $query->where('campaign.deadline', '>', now())
                    ->where('campaign.deadline', '<=', now()->addDays(7)),
                '30days' => $query->where('campaign.deadline', '>', now())
                    ->where('campaign.deadline', '<=', now()->addDays(30)),
                'ended' => $query->where('campaign.deadline', '<=', now()),
                default => self::isValidDeadlineFilter($deadline)
                    ? $query->where('campaign.deadline', '<=', self::deadlineForDay($deadline))
                    : $query,
            };
        }

        return $query;
    }

    /**
     * US19: Sort campaigns by recent activity, popularity, deadline, or recency.
     */
    public function scopeSortByCriterion(
        Builder $query,
        string $sort = 'recent',
        bool $hasSearchRank = false
    ): Builder {
        if ($sort === 'active') {
            return $query
                ->orderByDesc('recent_monetary_count')
                ->orderByDesc('recent_non_monetary_count')
                ->orderByDesc('recent_comments_count')
                ->orderByDesc('recent_updates_count')
                ->orderByDesc('campaign.created_at')
                ->orderByDesc('campaign.id');
        }

        if ($sort === 'popular') {
            return $query
                ->orderByDesc('raised')
                ->orderByDesc('backers_count')
                ->orderByDesc('campaign.created_at')
                ->orderByDesc('campaign.id');
        }

        if ($sort === 'deadline') {
            return $query
                ->orderBy('campaign.deadline', 'asc')
                ->orderBy('campaign.id', 'asc');
        }

        return $query
            ->orderByDesc('campaign.created_at')
            ->orderByDesc('campaign.id');
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path === null ? null : asset('storage/'.$this->cover_path);
    }

    /**
     * Serialize the campaign summary matching the A7 CampaignSummary OpenAPI schema.
     *
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'cover_url' => $this->coverUrl(),
            'description' => $this->description,
            'goal' => (float) $this->goal,
            'deadline' => $this->deadline?->toIso8601String(),
            'deadline_label' => $this->deadlineLabel(),
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'description' => $this->category->description,
            ] : null,
            'owner' => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ] : null,
            'raised' => (float) ($this->raised ?? $this->raisedAmount()),
            'backers' => (int) ($this->backers_count ?? $this->backersCount()),
            'updates_count' => (int) ($this->updates_count ?? $this->updates()->count()),
        ];
    }
}

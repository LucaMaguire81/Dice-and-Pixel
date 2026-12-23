<?php

namespace App\Support;

use App\Mail\ScheduledCampaignMail;
use App\Models\Campaign;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class ScheduledCampaignEmails
{
    private const MAX_ATTEMPTS = 5;

    public function queueClosures(): void
    {
        DB::table('campaign_closure')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('campaign_email_delivery')
                ->whereColumn('closure_id', 'campaign_closure.id'))
            ->chunkById(100, function ($closures): void {
                foreach ($closures as $closure) {
                    DB::table('campaign_email_delivery')->insertOrIgnore([
                        'recipient_id' => $closure->owner_id,
                        'closure_id' => $closure->id,
                        'available_at' => now(),
                    ]);
                }
            });
    }

    public function queueMonthlyDigests(): void
    {
        $period = now(Campaign::DEADLINE_TIMEZONE)->startOfMonth()->subMonth();

        $recipients = User::query()->where('status', 'active')->where('monthly_digest_enabled', true)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('campaign_email_delivery')
                ->whereColumn('recipient_id', 'users.id')
                ->where('period_start', $period->toDateString()))
            ->whereExists($this->digestCampaigns($period)->selectRaw('1')
                ->whereColumn('follow.user_id', 'users.id')->toBase())
            ->selectRaw('users.id, ?::date, ?::timestamptz', [$period->toDateString(), now()]);

        DB::table('campaign_email_delivery')->insertOrIgnoreUsing(
            ['recipient_id', 'period_start', 'available_at'], $recipients->toBase()
        );
    }

    private function duringFollowedMonth(Carbon $period): \Closure
    {
        $start = $period->copy()->utc();
        $end = $period->copy()->addMonth()->utc();

        return fn ($query) => $query->where('date', '>=', $start)->where('date', '<', $end)
            ->whereColumn('date', '>=', 'follow.followed_at');
    }

    private function monthlyClosures(Carbon $period): \Illuminate\Database\Query\Builder
    {
        // A midnight deadline ends the preceding support day, even after a delayed run.
        return DB::table('campaign_closure')
            ->whereColumn('campaign_id', 'campaign.id')
            ->whereColumn('deadline', '>', 'follow.followed_at')
            ->where('deadline', '>', $period->copy()->utc())
            ->where('deadline', '<=', $period->copy()->addMonth()->utc());
    }

    private function digestCampaigns(Carbon $period): Builder
    {
        $duringMonth = $this->duringFollowedMonth($period);

        return Campaign::query()->community()->publiclyVisible()
            ->join('follow', 'follow.campaign_id', '=', 'campaign.id')
            ->where('follow.followed_at', '<', $period->copy()->addMonth()->utc())
            ->where(function ($query) use ($duringMonth, $period): void {
                $query->whereHas('updates', $duringMonth)
                    ->orWhereHas('contributions', fn ($contributions) => $duringMonth($contributions)->where('is_valid', true))
                    ->orWhereExists($this->monthlyClosures($period)->selectRaw('1'));
            });
    }

    private function digestRows(User $user, Carbon $period): Collection
    {
        $duringMonth = $this->duringFollowedMonth($period);
        $monetary = $duringMonth(DB::table('contribution'))
            ->join('monetary_contribution', 'monetary_contribution.id', '=', 'contribution.id')
            ->whereColumn('contribution.campaign_id', 'campaign.id')
            ->where('contribution.is_valid', true)
            ->selectRaw('COALESCE(SUM(monetary_contribution.amount), 0)');

        return $this->digestCampaigns($period)->where('follow.user_id', $user->id)
            ->select('campaign.*')->withRaised()
            ->withCount([
                'updates as monthly_updates' => $duringMonth,
                'contributions as monthly_supports' => fn ($query) => $duringMonth($query)
                    ->where('is_valid', true)->whereHas('nonMonetaryContribution'),
            ])
            ->addSelect([
                'monthly_raised' => $monetary,
                'monthly_result' => $this->monthlyClosures($period)->select('status')->latest('deadline')->limit(1),
            ])
            ->orderBy('title')->get()
            ->map(fn (Campaign $campaign) => [
                'title' => $campaign->title,
                'url' => route('campaigns.show', $campaign->id),
                'status' => $campaign->status,
                'raised' => $campaign->fundedAmount(),
                'goal' => (float) $campaign->goal,
                'monthly_raised' => (float) $campaign->monthly_raised,
                'supports' => (int) $campaign->monthly_supports,
                'updates' => (int) $campaign->monthly_updates,
                'result' => $campaign->monthly_result,
            ]);
    }

    public function deliverPending(): void
    {
        DB::table('campaign_email_delivery')->whereNull('sent_at')->whereNull('cancelled_at')->whereNull('failed_at')
            ->where('attempts', '>=', self::MAX_ATTEMPTS)->where('claimed_at', '<=', now()->subMinutes(15))
            ->update(['failed_at' => now(), 'claimed_at' => null, 'last_error' => 'Delivery attempt interrupted']);

        for ($i = 0; $i < 100; $i++) {
            $delivery = $this->claim();
            if ($delivery === null) {
                return;
            }

            try {
                $user = User::find($delivery->recipient_id);
                $mail = $user?->status === 'active' ? $this->makeMail($delivery, $user) : null;

                if ($mail === null) {
                    $this->finish($delivery, ['cancelled_at' => now()]);

                    continue;
                }

                Mail::to($user->email)->send($mail);
                $this->finish($delivery, ['sent_at' => now(), 'last_error' => null]);
            } catch (\Throwable $exception) {
                $failed = $delivery->attempts >= self::MAX_ATTEMPTS;
                $this->finish($delivery, [
                    'last_error' => get_class($exception),
                    'failed_at' => $failed ? now() : null,
                    'available_at' => now()->addMinutes(5 * $delivery->attempts),
                ]);
                Log::warning('Scheduled campaign email could not be delivered', [
                    'delivery_id' => $delivery->id,
                    'attempts' => $delivery->attempts,
                    'failed' => $failed,
                    'exception_type' => get_class($exception),
                ]);
            }
        }
    }

    private function claim(): ?object
    {
        return DB::transaction(function (): ?object {
            $delivery = DB::table('campaign_email_delivery')
                ->whereNull('sent_at')->whereNull('cancelled_at')->whereNull('failed_at')
                ->where('available_at', '<=', now())
                ->where('attempts', '<', self::MAX_ATTEMPTS)
                ->where(fn ($query) => $query->whereNull('claimed_at')->orWhere('claimed_at', '<=', now()->subMinutes(15)))
                ->orderBy('id')->lock('FOR UPDATE SKIP LOCKED')->first();

            if ($delivery !== null) {
                $delivery->attempts++;
                DB::table('campaign_email_delivery')->where('id', $delivery->id)->update([
                    'attempts' => $delivery->attempts,
                    'claimed_at' => now(),
                ]);
            }

            return $delivery;
        });
    }

    private function finish(object $delivery, array $values): void
    {
        DB::table('campaign_email_delivery')->where('id', $delivery->id)
            ->where('attempts', $delivery->attempts)
            ->update($values + ['claimed_at' => null]);
    }

    private function makeMail(object $delivery, User $user): ?ScheduledCampaignMail
    {
        if ($delivery->closure_id !== null) {
            $closed = DB::table('campaign_closure')->join('campaign', 'campaign.id', '=', 'campaign_closure.campaign_id')
                ->where('campaign_closure.id', $delivery->closure_id)
                ->where('campaign_closure.owner_id', $user->id)
                ->where('campaign.user_id', $user->id)
                ->select('campaign_closure.*', 'campaign.title')->first();
            if ($closed === null) {
                return null;
            }

            $deadline = Carbon::parse($closed->deadline)->setTimezone(Campaign::DEADLINE_TIMEZONE);

            return new ScheduledCampaignMail('Your campaign has closed: '.$closed->title, [[
                'title' => $closed->title,
                'url' => route('campaigns.show', $closed->campaign_id),
                'status' => $closed->status,
                'raised' => (float) $closed->raised,
                'goal' => (float) $closed->goal,
                'deadline' => $deadline->isStartOfDay()
                    ? $deadline->subDay()->toDateString().' (until midnight, Lisbon)'
                    : $deadline->format('Y-m-d H:i').' (Lisbon)',
            ]]);
        }

        if (! $user->monthly_digest_enabled) {
            return null;
        }
        $period = Carbon::parse($delivery->period_start, Campaign::DEADLINE_TIMEZONE)->startOfMonth();
        $rows = $this->digestRows($user, $period);
        if ($rows->isEmpty()) {
            return null;
        }

        return new ScheduledCampaignMail('Your followed campaigns · '.$period->format('F Y'), $rows->all(),
            route('users.following', $user->id));
    }
}

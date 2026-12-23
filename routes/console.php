<?php

use App\Models\Campaign;
use App\Support\ScheduledCampaignEmails;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('campaigns:close-due', function (): void {
    $result = DB::selectOne('SELECT close_finished_campaigns() AS closed');
    if ((int) $result->closed > 0) {
        $this->info("Closed {$result->closed} campaign(s).");
    }
})->purpose('Close expired community campaigns and record their outcomes');

// Each Lisbon midnight is covered, as are legacy deadlines and missed runs.
Schedule::command('campaigns:close-due')->everyMinute()->withoutOverlapping(10);


Artisan::command('campaigns:queue-closure-emails', function (): void {
    app(ScheduledCampaignEmails::class)->queueClosures();
})->purpose('Queue one owner email for every recorded campaign closure');

Artisan::command('campaigns:queue-monthly-digests', function (): void {
    app(ScheduledCampaignEmails::class)->queueMonthlyDigests();
})->purpose('Queue the previous month summary once per eligible follower');

Artisan::command('campaigns:deliver-emails', function (): void {
    app(ScheduledCampaignEmails::class)->deliverPending();
})->purpose('Deliver or retry pending campaign emails');

Schedule::command('campaigns:queue-closure-emails')->everyMinute()->withoutOverlapping(10);
// Allow two catch-up days after an outage without mailing late opt-ins all month.
Schedule::command('campaigns:queue-monthly-digests')->daysOfMonth(1, 2, 3)->at('09:00')
    ->timezone(Campaign::DEADLINE_TIMEZONE)->withoutOverlapping(60);
Schedule::command('campaigns:deliver-emails')->everyMinute()->withoutOverlapping(20);

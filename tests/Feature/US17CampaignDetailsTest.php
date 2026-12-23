<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US17CampaignDetailsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * R203: guests can browse a public campaign details page with breadcrumb,
     * linked creator/category, status badge and accessible progress bar.
     */
    public function test_guest_sees_campaign_details_breadcrumb_links_and_progress_bar(): void
    {
        $campaign = Campaign::findOrFail(1);

        $response = $this->get(route('campaigns.show', $campaign->id));

        $response->assertOk();
        $response->assertSee($campaign->title);
        $response->assertSee('Campaign details');

        // Breadcrumb: Home -> Campaigns -> Category -> campaign title
        $response->assertSee('aria-label="breadcrumb"', false);
        $response->assertSee('href="'.route('home').'"', false);
        $response->assertSee('href="'.route('campaigns.index').'"', false);
        $response->assertSee(
            'href="'.route('campaigns.index', ['category' => $campaign->category_id]).'"',
            false
        );
        $response->assertSee('breadcrumb-item active', false);
        $response->assertSee($campaign->category->name);

        // Creator profile and category catalogue links
        $response->assertSee(
            'href="'.route('users.show', $campaign->creator->id).'"',
            false
        );
        $response->assertSee($campaign->creator->name);

        // Status badge and funding progress bar
        $response->assertSee('dp-badge dp-badge-active', false);
        $response->assertSee('role="progressbar"', false);
        $response->assertSee('aria-valuemin="0"', false);
        $response->assertSee('aria-valuemax="100"', false);
    }

    public function test_support_is_only_offered_to_eligible_viewers_of_open_campaigns(): void
    {
        $campaign = Campaign::findOrFail(1);
        $this->get('/campaigns/1')->assertSee('href="#campaign-support"', false);
        $closed = Campaign::whereIn('status', ['successful', 'unsuccessful'])->firstOrFail();
        $this->get('/campaigns/'.$closed->id)->assertOk()
            ->assertDontSee('href="#campaign-support"', false)
            ->assertSee('not currently accepting contributions');

        $campaign->collaborators()->syncWithoutDetaching([3]);
        foreach ([$campaign->creator, User::findOrFail(3)] as $manager) {
            $this->actingAs($manager)->get('/campaigns/1')->assertOk()
                ->assertDontSee('href="#campaign-support-panel"', false)
                ->assertSee('You cannot contribute to a campaign you manage.');
        }
    }

    /**
     * US17: the seeded Neon Depths campaign has raised 850 of a 20000 goal (4.3%).
     */
    public function test_funding_progress_percentage_matches_seeded_campaign(): void
    {
        $campaign = Campaign::findOrFail(1);

        $this->assertSame(4.3, $campaign->fundingPercentage());

        $response = $this->get(route('campaigns.show', $campaign->id));

        $response->assertOk();
        $response->assertSee('aria-valuenow="4.3"', false);
        $response->assertSee('4.3% funded');
        $response->assertSee('850.00 EUR');
        $response->assertSee('20,000.00 EUR');
    }

    /**
     * US17: campaigns above their goal keep the real percentage in the label while
     * the progress bar itself (and its ARIA value) is capped at 100%.
     */
    public function test_overfunded_campaign_shows_real_percentage_with_capped_bar(): void
    {
        $campaign = Campaign::create([
            'title' => 'Overfunded Prototype',
            'description' => 'A campaign funded above its goal.',
            'goal' => 1000.00,
            'deadline' => now()->addDays(15),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => 2,
        ]);

        $contributionId = DB::table('contribution')->insertGetId([
            'user_id' => 4,
            'campaign_id' => $campaign->id,
        ]);

        DB::table('monetary_contribution')->insert([
            'id' => $contributionId,
            'amount' => 1300.00,
            'stripe_transaction_id' => 'pi_overfunded',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('130% funded')
            ->assertDontSee('aria-valuenow="130"', false)
            ->assertDontSee('style="width: 130%"', false);

        $this->assertSame(130.0, $campaign->fundingPercentage());
        $this->assertSame(100.0, $campaign->fundingPercentageCapped());

        $response = $this->get(route('campaigns.show', $campaign->id));

        $response->assertOk();
        $response->assertSee('130.0% funded');
        $response->assertSee('aria-valuenow="100"', false);
        $response->assertSee('style="width: 100%"', false);
        $response->assertDontSee('style="width: 130%"', false);
    }

    /**
     * US17: an unknown campaign id returns 404.
     */
    public function test_unknown_campaign_returns_not_found(): void
    {
        $this->get('/campaigns/999999')->assertNotFound();
    }

    /**
     * R203 (PUB / OWN): archived campaigns remain visible to their owner but
     * are hidden from other users.
     */
    public function test_archived_campaign_visibility_is_preserved_for_owner_only(): void
    {
        $owner = User::findOrFail(2);
        $nonOwner = User::findOrFail(3);

        $campaign = Campaign::create([
            'title' => 'Archived Prototype',
            'description' => 'An archived campaign used to verify details visibility.',
            'goal' => 4000.00,
            'deadline' => now()->addDays(10),
            'status' => 'archived',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => $owner->id,
        ]);

        $ownerResponse = $this->actingAs($owner)->get(route('campaigns.show', $campaign->id));
        $ownerResponse->assertOk();
        $ownerResponse->assertSee('Archived Prototype');
        $ownerResponse->assertSee('This campaign is archived');

        $nonOwnerResponse = $this->actingAs($nonOwner)->get(route('campaigns.show', $campaign->id));
        $nonOwnerResponse->assertForbidden();

        $guestResponse = $this->get(route('campaigns.show', $campaign->id));
        $guestResponse->assertForbidden();
    }
}

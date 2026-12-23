<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\MonetaryContribution;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * US36 — View contributions to own campaigns.
 */
class US36ViewOwnCampaignContributionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/users/2/campaigns/contributions')->assertRedirect('/login');
    }

    public function test_other_user_cannot_view_another_creators_campaign_contributions(): void
    {
        $backer = User::findOrFail(4);

        $this->actingAs($backer)
            ->get('/users/2/campaigns/contributions')
            ->assertForbidden();
    }

    public function test_creator_sees_contributions_and_funding_totals_across_own_campaigns_only(): void
    {
        $creator = User::findOrFail(2);

        $response = $this->actingAs($creator)->get('/users/2/campaigns/contributions');

        $response->assertOk();
        $response->assertSee('Contributions to my campaigns');
        $response->assertSee('Neon Depths');
        $response->assertSee('2,050.00 EUR');
        $response->assertSee('500.00 EUR');
        $response->assertSee('1,200.00 EUR');

        // Mythic Forge belongs to Creator Two (user 3) and must never appear here.
        $response->assertDontSee('Mythic Forge');
    }

    public function test_anonymous_contributions_mask_contributor_identity_for_creator(): void
    {
        $creator = User::findOrFail(2);

        // Contribution #5 on campaign 1 is made anonymously by Rui Backer (user 10) for 100.00 EUR.
        $response = $this->actingAs($creator)->get('/users/2/campaigns/contributions?campaign=1');

        $response->assertOk();
        $response->assertSee('850.00 EUR');
        $response->assertSee('100.00 EUR');
        $response->assertSee('Anonymous backer');
        $response->assertSee('Backer');
        $response->assertSee('Ana Backer');
        $response->assertDontSee('Rui Backer');
    }

    public function test_creator_can_filter_by_campaign_type_and_validity(): void
    {
        $creator = User::findOrFail(2);

        $monetaryResponse = $this->actingAs($creator)->get('/users/2/campaigns/contributions?campaign=1&type=monetary');
        $monetaryResponse->assertOk();
        $monetaryResponse->assertSee('500.00 EUR');
        $monetaryResponse->assertSee('250.00 EUR');
        $monetaryResponse->assertSee('100.00 EUR');
        $monetaryResponse->assertDontSee('Social support');

        $nonMonetaryResponse = $this->actingAs($creator)->get('/users/2/campaigns/contributions?campaign=1&type=non_monetary');
        $nonMonetaryResponse->assertOk();
        $nonMonetaryResponse->assertSee('Like');
        $nonMonetaryResponse->assertSee('Social support');
        $nonMonetaryResponse->assertDontSee('500.00 EUR');

        // Mark one contribution invalidated and verify validity filters.
        DB::table('contribution')->where('id', 4)->update(['is_valid' => false]);

        $invalidResponse = $this->actingAs($creator)->get('/users/2/campaigns/contributions?campaign=1&validity=invalid');
        $invalidResponse->assertOk();
        $invalidResponse->assertSee('250.00 EUR');
        $invalidResponse->assertSee('Invalidated');
        $invalidResponse->assertDontSee('500.00 EUR');

        $validResponse = $this->actingAs($creator)->get('/users/2/campaigns/contributions?campaign=1&validity=valid');
        $validResponse->assertOk();
        $validResponse->assertSee('500.00 EUR');
        $validResponse->assertDontSee('250.00 EUR');
    }

    public function test_creator_cannot_filter_by_another_creators_campaign(): void
    {
        $creator = User::findOrFail(2);

        $this->actingAs($creator)
            ->get('/users/2/campaigns/contributions?campaign=2')
            ->assertNotFound();
    }

    public function test_user_without_campaigns_sees_empty_state(): void
    {
        $user = User::findOrFail(10);

        $response = $this->actingAs($user)->get('/users/10/campaigns/contributions');

        $response->assertOk();
        $response->assertSee('0.00 EUR');
        $response->assertSee('Your campaigns have not received any contributions yet.');
    }

    public function test_contributions_are_ordered_newest_first_and_paginated(): void
    {
        $creator = User::findOrFail(2);

        foreach (range(1, 18) as $i) {
            $contribution = Contribution::create([
                'date' => now()->subMinutes($i),
                'is_anonymous' => false,
                'is_valid' => true,
                'user_id' => 4,
                'campaign_id' => 1,
            ]);

            MonetaryContribution::create([
                'id' => $contribution->id,
                'amount' => 111 + ($i / 100),
                'stripe_transaction_id' => sprintf('pi_us36_page_%02d', $i),
            ]);
        }

        $firstPage = $this->actingAs($creator)->get('/users/2/campaigns/contributions');
        $firstPage->assertOk();
        $firstPage->assertSee('111.01 EUR');
        $firstPage->assertDontSee('111.18 EUR');

        $secondPage = $this->actingAs($creator)->get('/users/2/campaigns/contributions?page=2');
        $secondPage->assertOk();
        $secondPage->assertSee('111.18 EUR');
        $secondPage->assertDontSee('111.01 EUR');
    }

    public function test_my_campaigns_and_profile_pages_link_to_creator_contributions_page(): void
    {
        $creator = User::findOrFail(2);
        $other = User::findOrFail(3);

        $campaignsPage = $this->actingAs($creator)->get('/users/2/campaigns');
        $campaignsPage->assertOk();
        $campaignsPage->assertSee('Received Contributions');
        $campaignsPage->assertSee('/users/2/campaigns/contributions?campaign=1', false);

        $profilePage = $this->actingAs($creator)->get('/users/2');
        $profilePage->assertOk();
        $profilePage->assertSee('Contributions to my campaigns');
        $profilePage->assertSee('/users/2/campaigns/contributions', false);

        $otherProfileView = $this->actingAs($other)->get('/users/2');
        $otherProfileView->assertOk();
        $otherProfileView->assertDontSee('Contributions to my campaigns');
    }

    /**
     * The summary cards follow the active filters, so they never contradict the
     * rows listed underneath them.
     */
    public function test_summary_cards_follow_the_selected_filters(): void
    {
        $creator = User::findOrFail(2);

        $unfiltered = $this->actingAs($creator)->get("/users/{$creator->id}/campaigns/contributions");
        $unfiltered->assertOk();
        $unfiltered->assertSee('2,050.00 EUR');

        $invalidOnly = $this->actingAs($creator)->get("/users/{$creator->id}/campaigns/contributions?validity=invalid");
        $invalidOnly->assertOk();
        $invalidOnly->assertSee('0.00 EUR');
        $invalidOnly->assertDontSee('2,050.00 EUR');

        $nonMonetaryOnly = $this->actingAs($creator)->get("/users/{$creator->id}/campaigns/contributions?type=non_monetary");
        $nonMonetaryOnly->assertOk();
        // Only monetary contributions are excluded, so the "Valid raised" card
        // collapses while non-monetary rows stay listed.
        $nonMonetaryOnly->assertSee('0.00 EUR');
        $nonMonetaryOnly->assertDontSee('2,050.00 EUR');
    }

    /**
     * Nonsense query shapes degrade to "no filter" instead of a 500, and an
     * out-of-range page reports the page state rather than "no contributions".
     */
    public function test_odd_query_parameters_and_out_of_range_pages_are_handled(): void
    {
        $creator = User::findOrFail(2);

        $this->actingAs($creator)
            ->get("/users/{$creator->id}/campaigns/contributions?type[]=monetary&validity[]=valid")
            ->assertOk()
            ->assertSee('2,050.00 EUR');

        $this->actingAs($creator)
            ->get("/users/{$creator->id}/campaigns/contributions?page=99")
            ->assertOk()
            ->assertSee('This page has no contributions.')
            ->assertDontSee('Your campaigns have not received any contributions yet.');
    }

    /**
     * Progressive enhancement: filter form exposes AJAX target/sync hooks and
     * XHR filter requests return both updated summary stats and results markup.
     */
    public function test_creator_contributions_page_exposes_ajax_filter_hooks_and_supports_xhr_filtering(): void
    {
        $creator = User::findOrFail(2);

        $page = $this->actingAs($creator)->get("/users/{$creator->id}/campaigns/contributions");
        $page->assertOk();
        $page->assertSee('data-ajax-filter-form', false);
        $page->assertSee('data-ajax-filter-target="creator-contributions-results"', false);
        $page->assertSee('data-ajax-filter-sync="creator-contributions-stats"', false);
        $page->assertSee('id="creator-contributions-stats"', false);
        $page->assertSee('id="creator-contributions-results"', false);
        $page->assertSee('data-ajax-filter-reset', false);

        $xhr = $this->actingAs($creator)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get("/users/{$creator->id}/campaigns/contributions?campaign=1&type=monetary");

        $xhr->assertOk();
        $xhr->assertSee('id="creator-contributions-stats"', false);
        $xhr->assertSee('id="creator-contributions-results"', false);
        $xhr->assertSee('850.00 EUR');
        $xhr->assertSee('500.00 EUR');
        $xhr->assertSee('100.00 EUR');
        $xhr->assertSee('Anonymous backer');
        $xhr->assertDontSee('Rui Backer');
        $xhr->assertDontSee('Social support');
    }
}

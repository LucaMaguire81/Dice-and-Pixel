<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\MonetaryContribution;
use App\Models\NonMonetaryContribution;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US31ViewCampaignBackersTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Guests must sign in before viewing campaign backers.
     */
    public function test_guest_is_redirected_from_campaign_backers(): void
    {
        $response = $this->get('/campaigns/1/backers');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * Another authenticated user cannot view a campaign's backers list
     * and does not see the View Backers link on the campaign page.
     */
    public function test_non_owner_cannot_view_campaign_backers(): void
    {
        $campaign = Campaign::findOrFail(1);
        $otherUser = User::where('id', '!=', $campaign->user_id)->where('status', 'active')->firstOrFail();

        $this->actingAs($otherUser)
            ->get("/campaigns/{$campaign->id}")
            ->assertOk()
            ->assertDontSee('View Backers');

        $this->actingAs($otherUser)
            ->get("/campaigns/{$campaign->id}/backers")
            ->assertForbidden();
    }

    /**
     * Campaign creator reaches backers from the campaign detail,
     * and can inspect all backers and summary metrics.
     */
    public function test_creator_can_view_own_campaign_backers_and_navigation_links(): void
    {
        $campaign = Campaign::findOrFail(1);
        $creator = User::findOrFail($campaign->user_id);

        $this->actingAs($creator)
            ->get("/users/{$creator->id}/campaigns")
            ->assertOk()
            ->assertDontSee(route('campaigns.backers', $campaign->id), false);

        $this->actingAs($creator)
            ->get("/campaigns/{$campaign->id}")
            ->assertOk()
            ->assertSee('View Backers');

        $this->actingAs($creator)
            ->get("/campaigns/{$campaign->id}/backers")
            ->assertOk()
            ->assertSee('Campaign Backers')
            ->assertSee($campaign->title);
    }

    /**
     * Anonymous contributions keep the backer identity hidden even from the creator,
     * while public contributions display the backer name and profile link.
     */
    public function test_backers_list_respects_anonymity_and_shows_public_backers(): void
    {
        $creator = User::findOrFail(2);
        $publicBacker = User::findOrFail(4);
        $anonymousBacker = User::findOrFail(9);

        $campaign = Campaign::create([
            'title' => 'US31 Backers Visibility Test',
            'description' => 'Testing public vs anonymous backer visibility.',
            'goal' => 1000,
            'deadline' => now()->addDays(20),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => $creator->id,
        ]);

        $publicContribution = Contribution::create([
            'date' => now()->subHour(),
            'is_anonymous' => false,
            'is_valid' => true,
            'user_id' => $publicBacker->id,
            'campaign_id' => $campaign->id,
        ]);
        MonetaryContribution::create([
            'id' => $publicContribution->id,
            'amount' => 75.00,
            'stripe_transaction_id' => 'pi_us31_public_001',
        ]);

        $anonymousContribution = Contribution::create([
            'date' => now(),
            'is_anonymous' => true,
            'is_valid' => true,
            'user_id' => $anonymousBacker->id,
            'campaign_id' => $campaign->id,
        ]);
        MonetaryContribution::create([
            'id' => $anonymousContribution->id,
            'amount' => 120.00,
            'stripe_transaction_id' => 'pi_us31_anon_002',
        ]);

        $response = $this->actingAs($creator)->get("/campaigns/{$campaign->id}/backers");

        $response->assertOk();
        $response->assertSee($publicBacker->name);
        $response->assertSee(route('users.show', $publicBacker->id), false);
        $response->assertSee('75.00 EUR');
        $response->assertSee('Anonymous backer');
        $response->assertSee('120.00 EUR');
        $response->assertDontSee($anonymousBacker->name);
        $response->assertDontSee(route('users.show', $anonymousBacker->id), false);
    }

    /**
     * Creator can filter backers by support type and validation status.
     */
    public function test_creator_can_filter_backers_by_type_and_validity(): void
    {
        $creator = User::findOrFail(2);
        $monetaryUser = User::findOrFail(3);
        $likeUser = User::findOrFail(10);

        $campaign = Campaign::create([
            'title' => 'US31 Filterable Campaign',
            'description' => 'Testing monetary, non-monetary and invalidated filters.',
            'goal' => 500,
            'deadline' => now()->addDays(15),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => $creator->id,
        ]);

        $monetary = Contribution::create([
            'date' => now()->subMinutes(20),
            'is_anonymous' => false,
            'is_valid' => true,
            'user_id' => $monetaryUser->id,
            'campaign_id' => $campaign->id,
        ]);
        MonetaryContribution::create([
            'id' => $monetary->id,
            'amount' => 40.00,
            'stripe_transaction_id' => 'pi_us31_filter_003',
        ]);

        $like = Contribution::create([
            'date' => now()->subMinutes(10),
            'is_anonymous' => false,
            'is_valid' => false,
            'user_id' => $likeUser->id,
            'campaign_id' => $campaign->id,
        ]);
        NonMonetaryContribution::create([
            'id' => $like->id,
            'type' => 'like',
        ]);

        $this->actingAs($creator)
            ->get("/campaigns/{$campaign->id}/backers?type=monetary")
            ->assertOk()
            ->assertSee($monetaryUser->name)
            ->assertDontSee($likeUser->name);

        $this->actingAs($creator)
            ->get("/campaigns/{$campaign->id}/backers?type=non_monetary")
            ->assertOk()
            ->assertSee($likeUser->name)
            ->assertDontSee($monetaryUser->name)
            ->assertDontSee(route('users.show', $monetaryUser->id), false);

        $this->actingAs($creator)
            ->get("/campaigns/{$campaign->id}/backers?validity=invalid")
            ->assertOk()
            ->assertSee($likeUser->name)
            ->assertSee('Invalidated')
            ->assertDontSee($monetaryUser->name)
            ->assertDontSee(route('users.show', $monetaryUser->id), false);
    }

    /**
     * Empty state renders cleanly when a campaign has no contributions and missing campaigns return 404.
     */
    public function test_empty_state_and_missing_campaign_behavior(): void
    {
        $creator = User::findOrFail(2);

        $emptyCampaign = Campaign::create([
            'title' => 'US31 Empty Backers Campaign',
            'description' => 'No contributions yet.',
            'goal' => 800,
            'deadline' => now()->addDays(10),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => 1,
            'user_id' => $creator->id,
        ]);

        $this->actingAs($creator)
            ->get("/campaigns/{$emptyCampaign->id}/backers")
            ->assertOk()
            ->assertSee('This campaign has not received any backers yet.');

        $this->actingAs($creator)
            ->get('/campaigns/999999/backers')
            ->assertNotFound();
    }
}

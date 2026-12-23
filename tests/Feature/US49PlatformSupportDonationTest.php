<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\User;
use App\Services\StripeCheckoutService;
use App\Support\StripeCheckoutSession;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * US49 (Innovation) — Platform support donations, global/personal aesthetic milestones,
 * embedded comments, and report blocking on the official site campaign.
 */
class US49PlatformSupportDonationTest extends TestCase
{
    use DatabaseTransactions;

    private ?MockInterface $stripe = null;

    public function test_guest_can_view_official_platform_support_page_and_cannot_submit_donation(): void
    {
        $response = $this->get('/support-platform');

        $response->assertOk();
        $response->assertSee('Support Dice & Pixel');
        $response->assertSee('Official Platform Campaign');
        $response->assertSee('Ongoing');
        $response->assertSee('Community Launch');
        $response->assertSee('50.00 EUR');
        $response->assertSee('dp-tier-starter', false);
        $response->assertSee('dp-personal-tier-none', false);
        $response->assertSee('Personal Cosmetic Milestones');
        $response->assertSee('Sign in to donate');
        $response->assertDontSee('Full Campaign Details');
        $response->assertDontSee('text-danger', false);
        $response->assertDontSee('ad-free');

        $this->post('/support-platform/donate', [
            'amount' => 10.00,
        ])->assertRedirect('/login');
    }

    public function test_authenticated_user_can_donate_to_official_platform_campaign(): void
    {
        $backer = User::findOrFail(4);
        $officialId = Campaign::officialPlatformCampaign()->id;

        $this->payDonation($backer, 25.00);

        $contribution = Contribution::query()
            ->where('campaign_id', $officialId)
            ->where('user_id', $backer->id)
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertFalse((bool) $contribution->is_anonymous);
        $this->assertTrue((bool) $contribution->is_valid);

        $this->assertDatabaseHas('monetary_contribution', [
            'id' => $contribution->id,
            'amount' => 25.00,
        ]);

        $this->assertDatabaseHas('notification', [
            'type' => 'contribution',
            'user_id' => 1,
            'campaign_id' => $officialId,
        ]);

        $supportPage = $this->actingAs($backer)->get('/support-platform');
        $supportPage->assertOk();
        $supportPage->assertSee('25.00 EUR');
        $supportPage->assertSee($backer->name);

        $historyPage = $this->actingAs($backer)->get("/users/{$backer->id}/contributions");
        $historyPage->assertOk();
        $historyPage->assertSee('Support Dice &amp; Pixel', false);
        $historyPage->assertSee('25.00 EUR');
    }

    public function test_anonymous_donations_hide_public_identity_while_counting_toward_personal_tiers(): void
    {
        $donor = User::findOrFail(5);
        $officialId = Campaign::officialPlatformCampaign()->id;

        $this->payDonation($donor, 25.00, anonymous: true);

        $contribution = Contribution::query()
            ->where('campaign_id', $officialId)
            ->where('user_id', $donor->id)
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertTrue((bool) $contribution->is_anonymous);

        // Private view for the donor still reflects their personal aesthetic tier (Sapphire Knight >= 25 EUR).
        $donorPage = $this->actingAs($donor)->get('/support-platform');
        $donorPage->assertOk();
        $donorPage->assertSee('dp-personal-tier-sapphire', false);
        $donorPage->assertSee('Sapphire Knight');
        $donorPage->assertSee('Anonymous backer');

        // Public visitors & API never see the donor's name.
        Auth::logout();

        $publicPage = $this->get('/support-platform');
        $publicPage->assertOk();
        $publicPage->assertSee('25.00 EUR');
        $publicPage->assertSee('Anonymous backer');
        $publicPage->assertDontSee($donor->name);

        $apiResponse = $this->getJson("/api/campaigns/{$officialId}/contributions");
        $apiResponse->assertOk();
        $entry = collect($apiResponse->json())->firstWhere('id', $contribution->id);
        $this->assertNotNull($entry);
        $this->assertTrue($entry['is_anonymous']);
        $this->assertArrayNotHasKey('user', $entry);
    }

    public function test_platform_donation_validates_amount(): void
    {
        $donor = User::findOrFail(4);
        $officialId = Campaign::officialPlatformCampaign()->id;

        foreach (['', '0', '-5', '0.49', '0.501', 'abc', (string) (Contribution::MAX_MONETARY_AMOUNT + 1)] as $badAmount) {
            $response = $this->actingAs($donor)
                ->from('/support-platform')
                ->post('/support-platform/donate', [
                    'amount' => $badAmount,
                ]);

            $response->assertRedirect('/support-platform');
            $response->assertSessionHasErrors(['amount']);
        }

        $this->assertSame(0, Contribution::where('campaign_id', $officialId)->count());
    }

    public function test_platform_owner_cannot_self_donate_or_delete_official_campaign(): void
    {
        $admin = User::findOrFail(1);
        $officialId = Campaign::officialPlatformCampaign()->id;

        $supportPage = $this->actingAs($admin)->get('/support-platform');
        $supportPage->assertOk();
        $supportPage->assertSee('You manage this official platform campaign');

        $this->actingAs($admin)
            ->post('/support-platform/donate', [
                'amount' => 10.00,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete("/campaigns/{$officialId}")
            ->assertForbidden();

        $this->assertDatabaseHas('campaign', [
            'id' => $officialId,
            'is_platform_official' => true,
            'status' => 'active',
        ]);
    }

    public function test_database_enforces_single_official_platform_campaign(): void
    {
        $this->expectException(QueryException::class);

        DB::table('campaign')->insert([
            'title' => 'Duplicate Official Campaign',
            'description' => 'Should be rejected by the partial unique index.',
            'goal' => 1000.00,
            'deadline' => now()->addDays(30),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'is_platform_official' => true,
            'category_id' => 1,
            'user_id' => 1,
        ]);
    }

    public function test_closed_platform_campaign_blocks_donations(): void
    {
        $donor = User::findOrFail(4);
        $officialId = Campaign::officialPlatformCampaign()->id;

        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
        DB::table('campaign')->where('id', $officialId)->update(['status' => 'archived']);

        $response = $this->actingAs($donor)->post('/support-platform/donate', [
            'amount' => 10.00,
        ]);

        $response->assertRedirect('/support-platform');
        $response->assertSessionHasErrors(['donation']);
        $this->assertSame(0, Contribution::where('campaign_id', $officialId)->count());
    }

    public function test_navigation_and_home_surface_official_platform_campaign_without_exposing_in_listings(): void
    {
        $admin = User::findOrFail(1);
        $officialId = Campaign::officialPlatformCampaign()->id;

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Support Us');
        $home->assertSee('/support-platform', false);
        $home->assertDontSee('bi-heart-fill', false);

        $myCampaigns = $this->actingAs($admin)->get("/users/{$admin->id}/campaigns");
        $myCampaigns->assertOk();
        $myCampaigns->assertSee('You have not created any campaigns yet.');
        $myCampaigns->assertDontSee("/campaigns/{$officialId}", false);

        $adminProfile = $this->actingAs($admin)->get("/users/{$admin->id}");
        $adminProfile->assertOk();
        $adminProfile->assertSee('No campaigns created yet.');
        $adminProfile->assertDontSee("/campaigns/{$officialId}", false);

        $catalogue = $this->get('/campaigns');
        $catalogue->assertOk();
        $catalogue->assertDontSee("/campaigns/{$officialId}", false);

        $this->get("/campaigns/{$officialId}")->assertRedirect('/support-platform');
    }

    public function test_users_can_comment_on_platform_support_page_but_cannot_report_official_campaign(): void
    {
        $user = User::findOrFail(4);
        $officialId = Campaign::officialPlatformCampaign()->id;

        $page = $this->actingAs($user)->get('/support-platform');
        $page->assertOk();
        $page->assertSee('id="campaign-comments"', false);
        $page->assertSee('id="comment-form"', false);
        $page->assertDontSee('Report this campaign');

        // Normal POST comment redirects back to /support-platform#campaign-comments
        $this->actingAs($user)
            ->post("/campaigns/{$officialId}/comments", ['content' => 'Love supporting Dice & Pixel!'])
            ->assertRedirect('/support-platform#campaign-comments');

        // AJAX JSON comment succeeds with 201
        $this->actingAs($user)
            ->postJson("/campaigns/{$officialId}/comments", ['content' => 'Milestone themes look awesome.'])
            ->assertCreated();

        $updatedPage = $this->get('/support-platform');
        $updatedPage->assertSee('Love supporting Dice &amp; Pixel!', false);
        $updatedPage->assertSee('Milestone themes look awesome.');

        // Reporting the official site campaign is forbidden
        $this->actingAs($user)
            ->post("/campaigns/{$officialId}/reports", ['reason' => 'Trying to abuse report on official platform campaign.'])
            ->assertForbidden();
    }

    public function test_global_and_personal_aesthetic_milestones_progress_independently_without_cap(): void
    {
        $donorA = User::findOrFail(4);
        $donorB = User::findOrFail(5);

        $this->get('/support-platform')
            ->assertOk()
            ->assertSee('dp-tier-starter', false)
            ->assertSee('dp-personal-tier-none', false)
            ->assertSee('Pixel Spark')
            ->assertSee('Ember Spark')
            ->assertSee('50,000 EUR')
            ->assertSee('1,000 EUR');

        // Donor A donates 5 EUR -> personal tier 1 (ember), global still starter (< 50 EUR)
        $this->payDonation($donorA, 5.00);

        $this->actingAs($donorA)->get('/support-platform')
            ->assertOk()
            ->assertSee('dp-tier-starter', false)
            ->assertSee('dp-personal-tier-ember', false);

        // Donor A donates 70 EUR more (75 total) -> personal tier 3 (velvet >= 75), global tier 1 (spark >= 50)
        $this->payDonation($donorA, 70.00);

        $this->actingAs($donorA)->get('/support-platform')
            ->assertOk()
            ->assertSee('dp-tier-spark', false)
            ->assertSee('dp-personal-tier-velvet', false);

        // Donor A donates 425 EUR more (500 total) -> personal tier 5 (bloodmoon >= 500)
        $this->payDonation($donorA, 425.00);

        $this->actingAs($donorA)->get('/support-platform')
            ->assertOk()
            ->assertSee('dp-personal-tier-bloodmoon', false)
            ->assertSee('Bloodmoon Monarch');

        // Donor A pushes past 1,000 EUR (adds 500 -> 1,000 total) -> personal tier 6 (celestial >= 1000), global tier 4 (cobalt >= 750)
        $this->payDonation($donorA, 500.00);

        $this->actingAs($donorA)->get('/support-platform')
            ->assertOk()
            ->assertSee('dp-tier-cobalt', false)
            ->assertSee('dp-personal-tier-celestial', false)
            ->assertSee('All 6 personal styles unlocked!');

        // Donor B has donated 0 EUR -> sees upgraded global cobalt theme, but stays at personal none tier
        $this->actingAs($donorB)->get('/support-platform')
            ->assertOk()
            ->assertSee('dp-tier-cobalt', false)
            ->assertSee('dp-personal-tier-none', false);

        // Push past molten (20k), void (32.5k), and mythic (50k+) and verify infinite donations still work
        $this->payDonation($donorA, 19000.00);
        $this->get('/support-platform')->assertOk()->assertSee('dp-tier-molten', false);

        $this->payDonation($donorA, 12500.00);
        $this->get('/support-platform')
            ->assertOk()
            ->assertSee('dp-tier-void', false)
            ->assertSee('Supernova Halo');

        $this->payDonation($donorA, 17500.00);
        $this->payDonation($donorA, 50.00);

        $this->actingAs($donorA)->get('/support-platform')
            ->assertOk()
            ->assertSee('dp-tier-mythic', false)
            ->assertSee('50,050.00 EUR')
            ->assertSee('All 12 global checkpoints unlocked');
    }

    public function test_profile_displays_public_supporter_tier_while_respecting_anonymous_donations(): void
    {
        $publicDonor = User::findOrFail(4);
        $anonDonor = User::findOrFail(5);
        $viewer = User::findOrFail(3);

        // Public donor reaches Amethyst Noble (75 EUR)
        $this->payDonation($publicDonor, 75.00);

        $this->actingAs($publicDonor)->get("/users/{$publicDonor->id}")
            ->assertOk()
            ->assertSee('Amethyst Noble')
            ->assertSee('Platform Supporter')
            ->assertSee('dp-profile-tier-velvet', false);

        $this->actingAs($viewer)->get("/users/{$publicDonor->id}")
            ->assertOk()
            ->assertSee('Amethyst Noble')
            ->assertSee('Platform Supporter')
            ->assertSee('dp-profile-tier-velvet', false);

        // Anonymous donor reaches Gilded Legend (200 EUR) privately (with colored username), hidden from others on profile
        $this->payDonation($anonDonor, 200.00, anonymous: true);

        $this->actingAs($anonDonor)->get("/users/{$anonDonor->id}")
            ->assertOk()
            ->assertSee('Gilded Legend')
            ->assertSee('dp-profile-tier-auric', false)
            ->assertSee('dp-username-tier-auric', false);

        $this->actingAs($viewer)->get("/users/{$anonDonor->id}")
            ->assertOk()
            ->assertDontSee('Gilded Legend')
            ->assertDontSee('dp-profile-tier-auric', false)
            ->assertDontSee('dp-username-tier-auric', false);

        // Anonymous donor reaches Bloodmoon Monarch (500 EUR total) privately, unlocking profile bloodmoon aura
        $this->payDonation($anonDonor, 300.00, anonymous: true);

        $this->actingAs($anonDonor)->get("/users/{$anonDonor->id}")
            ->assertOk()
            ->assertSee('Bloodmoon Monarch')
            ->assertSee('dp-profile-bg-bloodmoon', false)
            ->assertSee('dp-username-tier-bloodmoon', false);
    }

    public function test_user_can_instantly_switch_supporter_skin_from_profile_once_two_skins_are_unlocked(): void
    {
        $donor = User::findOrFail(4);

        // With only 1 skin unlocked (5 EUR -> Ember Spark), the Skin switcher button stays hidden
        $this->payDonation($donor, 5.00);

        $this->actingAs($donor)->get("/users/{$donor->id}")
            ->assertOk()
            ->assertSee('Ember Spark')
            ->assertDontSee('dp-skin-switcher-btn', false);

        // Unlock all 6 tiers (add 995 -> 1,000 EUR -> Astral Sovereign)
        $this->payDonation($donor, 995.00);

        // Profile page now shows the instant Skin switcher button with Auto + unlocked skins
        $this->actingAs($donor)->get("/users/{$donor->id}")
            ->assertOk()
            ->assertSee('dp-skin-switcher-btn', false)
            ->assertSee('Supporter Skins')
            ->assertSee('Auto (Highest Unlocked)')
            ->assertSee('Bloodmoon Monarch')
            ->assertSee('Astral Sovereign');

        // Instant 1-click switch to Bloodmoon Monarch (tier 5) via PATCH without editing profile fields
        $this->actingAs($donor)->patch("/users/{$donor->id}/supporter-theme", [
            'equipped_platform_tier' => 'bloodmoon',
        ])->assertRedirect("/users/{$donor->id}");

        $donor->refresh();

        $this->actingAs($donor)->get("/users/{$donor->id}")
            ->assertOk()
            ->assertSee('Bloodmoon Monarch')
            ->assertSee('dp-profile-header-bloodmoon', false)
            ->assertDontSee('dp-profile-header-celestial', false);

        $this->actingAs($donor)->get('/support-platform')
            ->assertOk()
            ->assertSee('dp-personal-tier-bloodmoon', false)
            ->assertSee('Tier 6 / 6');

        // Switch to Default (No Skin) -> 'none'
        $this->actingAs($donor)->patch("/users/{$donor->id}/supporter-theme", [
            'equipped_platform_tier' => 'none',
        ])->assertRedirect("/users/{$donor->id}");

        $donor->refresh();

        $this->actingAs($donor)->get("/users/{$donor->id}")
            ->assertOk()
            ->assertSee('dp-skin-switcher-btn', false)
            ->assertDontSee('Platform Supporter')
            ->assertDontSee('dp-profile-header-tiered', false);

        // Switch back to Auto (Highest Unlocked) -> restores Astral Sovereign automatically
        $this->actingAs($donor)->patch("/users/{$donor->id}/supporter-theme", [
            'equipped_platform_tier' => '',
        ])->assertRedirect("/users/{$donor->id}");

        $donor->refresh();
        $this->assertNull($donor->equipped_platform_tier);

        $this->actingAs($donor)->get("/users/{$donor->id}")
            ->assertOk()
            ->assertSee('Astral Sovereign')
            ->assertSee('dp-profile-header-celestial', false);

        // Top Platform Supporters leaderboard ranks aggregated totals highest first,
        // and repeated donations (even mixed public + anonymous) by the same user count as 1 supporter.
        $this->payDonation($donor, 50.00, anonymous: true);

        $supportPage = $this->actingAs($donor)->get('/support-platform');
        $supportPage->assertOk()
            ->assertSee('Top Platform Supporters')
            ->assertSeeInOrder(['#1', $donor->name, '1,000.00 EUR'])
            ->assertSeeInOrder(['<span class="dp-stat-value">1</span>', '<span class="dp-stat-label">Supporter</span>'], false);

        // Another user who has NOT unlocked Astral Sovereign cannot spoof it (nor change someone else's skin)
        $smallDonor = User::findOrFail(5);
        $this->payDonation($smallDonor, 25.00, anonymous: true);

        $this->get('/support-platform')
            ->assertOk()
            ->assertSeeInOrder(['<span class="dp-stat-value">2</span>', '<span class="dp-stat-label">Supporters</span>'], false);

        $this->actingAs($smallDonor)
            ->patch("/users/{$smallDonor->id}/supporter-theme", [
                'equipped_platform_tier' => 'celestial',
            ])
            ->assertRedirect("/users/{$smallDonor->id}")
            ->assertSessionHasErrors(['equipped_platform_tier']);

        $this->actingAs($smallDonor)
            ->patch("/users/{$donor->id}/supporter-theme", [
                'equipped_platform_tier' => 'none',
            ])
            ->assertForbidden();
    }

    private function payDonation(User $donor, float $amount, bool $anonymous = false): void
    {
        $campaign = Campaign::officialPlatformCampaign();
        $cents = (int) round($amount * 100);
        $reference = 'us49_'.Contribution::count();
        $sessionId = 'cs_test_'.$reference;
        $paymentId = 'pi_test_'.$reference;
        $checkoutUrl = 'https://checkout.stripe.com/c/pay/'.$sessionId;

        $service = $this->stripe ??= $this->partialMock(StripeCheckoutService::class);
        $service->shouldReceive('createSession')
            ->once()
            ->withArgs(fn (Campaign $target, User $payer, int $charge, bool $private) => $target->is($campaign) && $payer->is($donor) && $charge === $cents && $private === $anonymous
            )
            ->andReturn($checkoutUrl);

        $count = $campaign->contributions()->count();
        $this->actingAs($donor)
            ->post('/support-platform/donate', ['amount' => $amount, 'is_anonymous' => $anonymous])
            ->assertStatus(303)
            ->assertRedirect($checkoutUrl);
        $this->assertSame($count, $campaign->contributions()->count());

        $service->shouldReceive('retrieveSession')
            ->once()
            ->with($sessionId)
            ->andReturn(new StripeCheckoutSession(
                $sessionId, 'paid', $cents, $paymentId, $campaign->id, $donor->id, $anonymous,
            ));

        $this->get(route('campaigns.contributions.complete', [
            'campaign' => $campaign->id,
            'session_id' => $sessionId,
        ]))->assertRedirect('/support-platform')->assertSessionHas('success');

        $this->assertDatabaseHas('monetary_contribution', [
            'stripe_transaction_id' => $paymentId,
            'amount' => $amount,
        ]);
    }
}

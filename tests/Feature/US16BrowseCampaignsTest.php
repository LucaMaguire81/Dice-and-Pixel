<?php

namespace Tests\Feature;

use App\Models\Campaign;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US16BrowseCampaignsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Start each test from the demo data, regardless of test order.
        DB::unprepared(file_get_contents(base_path('sql/demo_populate.sql')));
    }

    /**
     * R202 (PUB): the catalogue lists the campaigns that the public may see,
     * without needing an account.
     */
    public function test_guest_can_browse_the_campaign_catalogue(): void
    {
        $response = $this->get('/campaigns');

        $response->assertStatus(200);
        $response->assertSee('Campaigns');
        $response->assertSee('Neon Depths');
        $response->assertSee('Mythic Forge');
    }

    /**
     * R202: archived and suspended campaigns are not part of the public
     * catalogue, even when they are not filtered out explicitly.
     */
    public function test_catalogue_hides_campaigns_that_are_not_public(): void
    {
        $this->allowCampaignUpdates();

        Campaign::whereKey(1)->update(['status' => 'archived']);
        Campaign::whereKey(2)->update(['status' => 'suspended']);

        $response = $this->get('/campaigns');

        $response->assertStatus(200);
        $response->assertDontSee('Neon Depths');
        $response->assertDontSee('Mythic Forge');
    }

    /**
     * R202: every card links to the campaign details page and shows the goal
     * and the amount raised, so the catalogue is a real browsing surface.
     */
    public function test_each_card_links_to_the_campaign_and_shows_its_progress(): void
    {
        $response = $this->get('/campaigns');

        $response->assertStatus(200);
        $response->assertSee(route('campaigns.show', 1));
        $response->assertSee('850.00 EUR');
    }

    /**
     * R202: the catalogue is paginated, so a large number of campaigns does not
     * produce one enormous page.
     */
    public function test_catalogue_is_paginated(): void
    {
        $this->allowCampaignUpdates();

        for ($i = 1; $i <= 15; $i++) {
            Campaign::create([
                'title' => 'Bulk Campaign '.$i,
                'description' => 'Generated campaign used to force a second page.',
                'goal' => 1000.00,
                'deadline' => now()->addDays(30),
                'status' => 'active',
                'is_opening_fee_paid' => true,
                'category_id' => 1,
                'user_id' => 2,
            ]);
        }

        $firstPage = $this->get('/campaigns');
        $firstPage->assertStatus(200);
        $firstPage->assertSee('?page=2');

        $secondPage = $this->get('/campaigns?page=2');
        $secondPage->assertStatus(200);
        $secondPage->assertSee('Bulk Campaign');
    }

    /**
     * R202: an empty result keeps the page usable and explains what happened.
     */
    public function test_catalogue_shows_an_empty_state(): void
    {
        $this->allowCampaignUpdates();

        Campaign::query()->update(['status' => 'archived']);

        $response = $this->get('/campaigns');

        $response->assertStatus(200);
        $response->assertSee('dp-empty', false);
    }

    /**
     * The campaign_ownership_guard trigger requires app.is_admin for direct updates.
     */
    private function allowCampaignUpdates(): void
    {
        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
    }
}

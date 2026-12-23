<?php

namespace Tests\Feature;

use App\Models\Campaign;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class US11HomeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Start each test from the demo data, regardless of test order.
        DB::unprepared(file_get_contents(base_path('sql/demo_populate.sql')));
    }

    /**
     * R201 (PUB): guests can see the home page and the active campaigns.
     */
    public function test_guest_can_see_the_home_page(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Active campaigns');
        $response->assertSee('Neon Depths');
        $response->assertSee('Mythic Forge');
    }

    /**
     * R201: only campaigns that are active and not past their deadline are listed.
     */
    public function test_home_only_lists_active_campaigns(): void
    {
        $this->allowCampaignUpdates();

        Campaign::whereKey(1)->update(['status' => 'archived']);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('Neon Depths');
        $response->assertSee('Mythic Forge');
    }

    /**
     * R201: each card shows the amount raised and the funding percentage.
     */
    public function test_home_shows_funding_progress(): void
    {
        $response = $this->get('/');

        // Neon Depths: 850 EUR raised of a 20000 EUR goal.
        $response->assertSee('850.00 EUR');
        $response->assertSee('4.3%');
    }

    /**
     * R201: an empty state is shown when there are no active campaigns.
     */
    public function test_home_shows_empty_state_without_active_campaigns(): void
    {
        $this->allowCampaignUpdates();

        Campaign::query()->update(['status' => 'archived']);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('There are no active campaigns right now');
    }

    /**
     * The campaign_ownership_guard trigger requires app.is_admin for direct updates.
     */
    private function allowCampaignUpdates(): void
    {
        DB::statement("SELECT set_config('app.is_admin', 'true', true)");
    }
}

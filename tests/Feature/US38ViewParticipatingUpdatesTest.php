<?php

namespace Tests\Feature;

use App\Models\CampaignUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * US38 — View participating campaign updates.
 *
 * An authenticated user can follow every update posted on the campaigns they
 * contributed to, while other users are forbidden.
 */
class US38ViewParticipatingUpdatesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/users/4/updates')->assertRedirect('/login');
    }

    public function test_user_sees_updates_only_from_campaigns_they_support(): void
    {
        // Backer (user 4) contributes to campaigns 1, 2, 3, 5, 6, 7, 9, 10 and 14.
        $backer = User::findOrFail(4);

        $response = $this->actingAs($backer)->get('/users/4/updates');

        $response->assertOk();
        $response->assertSee('Updates from campaigns I support');
        $response->assertSee('Stretch goal announced');
        $response->assertSee('Rulebook preview');
        $response->assertSee('Concept art reveal');
        $response->assertSee('Combat prototype');
        $response->assertSee('Demo weekend');
        $response->assertSee('Final playtest');
        $response->assertSee('New track preview');

        // Campaigns 4 and 8 have updates but the backer does not participate in them.
        $response->assertDontSee('Farming demo live');
        $response->assertDontSee('Worldbuilding update');
    }

    public function test_other_users_cannot_view_a_participating_updates_feed(): void
    {
        $otherBacker = User::findOrFail(9);

        $this->actingAs($otherBacker)->get('/users/4/updates')->assertForbidden();
    }

    public function test_user_without_participation_sees_the_empty_state(): void
    {
        // The administrator has no contributions.
        $admin = User::findOrFail(1);

        $response = $this->actingAs($admin)->get('/users/1/updates');

        $response->assertOk();
        $response->assertSee('You have not supported any campaigns yet.');
    }

    public function test_user_can_filter_by_a_campaign_they_support(): void
    {
        $backer = User::findOrFail(4);

        $this->actingAs($backer)
            ->get('/users/4/updates?campaign=1')
            ->assertOk()
            ->assertSee('Stretch goal announced')
            ->assertSee('First milestone')
            ->assertSee('Neon Depths (2)')
            ->assertDontSee('Rulebook preview');
    }

    public function test_user_cannot_filter_by_a_campaign_they_do_not_support(): void
    {
        $backer = User::findOrFail(4);

        $this->actingAs($backer)->get('/users/4/updates?campaign=4')->assertNotFound();
    }

    public function test_filtering_a_supported_campaign_without_updates_shows_the_empty_state(): void
    {
        // Campaign 14 is supported but has no updates.
        $backer = User::findOrFail(4);

        $this->actingAs($backer)
            ->get('/users/4/updates?campaign=14')
            ->assertOk()
            ->assertSee('This campaign has not posted any updates yet.');
    }

    public function test_contributions_and_profile_link_to_the_updates_feed(): void
    {
        $backer = User::findOrFail(4);

        $contributions = $this->actingAs($backer)->get('/users/4/contributions');
        $contributions->assertOk();
        $contributions->assertSee('Campaign updates');
        $contributions->assertSee('/users/4/updates', false);

        $profile = $this->actingAs($backer)->get('/users/4');
        $profile->assertOk();
        $profile->assertSee('Updates from campaigns I support');
        $profile->assertSee('/users/4/updates', false);
    }

    public function test_updates_are_ordered_newest_first(): void
    {
        $backer = User::findOrFail(4);

        $response = $this->actingAs($backer)->get('/users/4/updates');

        $response->assertSeeInOrder([
            'Final playtest',
            'Combat prototype',
            'New track preview',
            'Concept art reveal',
            'Demo weekend',
            'Stretch goal announced',
            'Rulebook preview',
            'First milestone',
        ]);
    }

    public function test_updates_are_paginated(): void
    {
        $backer = User::findOrFail(4);

        foreach (range(1, 20) as $i) {
            CampaignUpdate::create([
                'title' => sprintf('Fresh update #%02d', $i),
                'content' => 'A brand new update for the campaign the backer supports.',
                'date' => now()->subMinutes($i),
                'campaign_id' => 1,
            ]);
        }

        $firstPage = $this->actingAs($backer)->get('/users/4/updates');
        $firstPage->assertSee('Fresh update #01');
        $firstPage->assertDontSee('Fresh update #20');

        $secondPage = $this->actingAs($backer)->get('/users/4/updates?page=2');
        $secondPage->assertSee('Fresh update #20');
        $secondPage->assertDontSee('Fresh update #01');
    }
}

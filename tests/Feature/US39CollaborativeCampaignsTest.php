<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US39CollaborativeCampaignsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_explicit_archive_preserves_a_campaign_without_contributions(): void
    {
        $owner = User::findOrFail(2);
        $campaign = Campaign::create([
            'title' => 'Archive without deleting',
            'description' => 'Campaign to preserve.',
            'goal' => 1000,
            'deadline' => now()->addDays(30),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => Category::firstOrFail()->id,
            'user_id' => $owner->id,
        ]);
        $campaign->collaborators()->attach(3);

        $this->actingAs($owner)->put(route('campaigns.archive', $campaign->id))
            ->assertRedirect(route('users.campaigns', $owner->id));

        $this->put(route('campaigns.archive', $campaign->id))->assertSessionHasErrors('status');
        $this->delete(route('campaigns.destroy', $campaign->id))->assertSessionHasErrors('status');
        $this->assertSame('archived', $campaign->fresh()->status);
        $this->assertTrue($campaign->fresh()->isCollaborator(User::findOrFail(3)));
    }

    public function test_primary_owner_can_add_and_remove_collaborators_while_others_cannot(): void
    {
        $owner = User::findOrFail(2);
        $collaborator = User::findOrFail(3);
        $outsider = User::findOrFail(4);
        $category = Category::firstOrFail();

        $campaign = Campaign::create([
            'title' => 'Co-op Pixel Realm',
            'description' => 'A collaborative indie adventure.',
            'goal' => 4000.00,
            'deadline' => now()->addDays(30),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $owner->id,
        ]);

        $this->get("/campaigns/{$campaign->id}/collaborators")->assertRedirect('/login');
        $this->actingAs($outsider)->get("/campaigns/{$campaign->id}/collaborators")->assertForbidden();
        $this->actingAs($outsider)->post("/campaigns/{$campaign->id}/collaborators", ['email' => $collaborator->email])->assertForbidden();

        $this->actingAs($owner)
            ->get("/campaigns/{$campaign->id}/collaborators")
            ->assertOk()
            ->assertSee('Campaign Collaborators');

        $addResponse = $this->actingAs($owner)
            ->post("/campaigns/{$campaign->id}/collaborators", ['email' => $collaborator->email]);

        $addResponse->assertRedirect("/campaigns/{$campaign->id}/collaborators");
        $this->assertTrue($campaign->fresh()->isCollaborator($collaborator));

        $this->actingAs($outsider)
            ->delete("/campaigns/{$campaign->id}/collaborators/{$collaborator->id}")
            ->assertForbidden();

        $removeResponse = $this->actingAs($owner)
            ->delete("/campaigns/{$campaign->id}/collaborators/{$collaborator->id}");

        $removeResponse->assertRedirect("/campaigns/{$campaign->id}/collaborators");
        $this->assertFalse($campaign->fresh()->isCollaborator($collaborator));
    }

    public function test_collaborator_can_edit_campaign_post_update_and_view_backers_but_cannot_delete_or_contribute(): void
    {
        $owner = User::findOrFail(2);
        $collaborator = User::findOrFail(3);
        $category = Category::firstOrFail();

        $campaign = Campaign::create([
            'title' => 'Shared Tabletop Project',
            'description' => 'Initial shared description.',
            'goal' => 6000.00,
            'deadline' => now()->addDays(30),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $owner->id,
        ]);
        $campaign->collaborators()->attach($collaborator->id);

        $this->actingAs($collaborator)
            ->get("/users/{$collaborator->id}/campaigns")
            ->assertOk()
            ->assertSee('Shared Tabletop Project')
            ->assertSee('Collaborator')
            ->assertDontSee(route('users.comments', ['user' => $collaborator->id, 'campaign' => $campaign->id]), false)
            ->assertDontSee(route('users.campaigns.contributions', ['user' => $collaborator->id, 'campaign' => $campaign->id]), false);

        $this->put(route('campaigns.archive', $campaign->id))->assertForbidden();

        $this->actingAs($collaborator)
            ->get("/campaigns/{$campaign->id}/edit")
            ->assertOk();

        $this->actingAs($collaborator)
            ->put("/campaigns/{$campaign->id}", [
                'title' => 'Shared Tabletop Project Updated',
                'description' => 'Updated by collaborator.',
                'category_id' => $category->id,
                'goal' => 6500.00,
                'deadline' => now()->addDays(35)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect("/campaigns/{$campaign->id}");

        $this->assertSame('Shared Tabletop Project Updated', $campaign->fresh()->title);

        $this->actingAs($collaborator)
            ->post("/campaigns/{$campaign->id}/updates", [
                'title' => 'Co-creator Milestone',
                'content' => 'Collaborator posted a progress update.',
            ])
            ->assertRedirect("/campaigns/{$campaign->id}");

        $this->assertDatabaseHas('campaign_update', [
            'campaign_id' => $campaign->id,
            'title' => 'Co-creator Milestone',
        ]);

        $this->actingAs($collaborator)->get("/campaigns/{$campaign->id}/backers")->assertOk();
        $this->actingAs($collaborator)->get("/campaigns/{$campaign->id}/media")->assertOk();

        // Primary-owner-only and non-backer protections
        $this->actingAs($collaborator)->get("/campaigns/{$campaign->id}/collaborators")->assertForbidden();
        $this->actingAs($collaborator)->delete("/campaigns/{$campaign->id}")->assertForbidden();
        $this->actingAs($collaborator)->post("/campaigns/{$campaign->id}/contributions", ['amount' => 25])->assertForbidden();
        $this->actingAs($collaborator)->post("/campaigns/{$campaign->id}/reports", ['reason' => 'Collaborator cannot report own campaign.'])->assertForbidden();
    }

    public function test_collaborator_invitation_validates_owner_duplicate_and_unknown_email(): void
    {
        $owner = User::findOrFail(2);
        $category = Category::firstOrFail();

        $campaign = Campaign::create([
            'title' => 'Validation Test Campaign',
            'description' => 'Testing collaborator invite validation.',
            'goal' => 1500.00,
            'deadline' => now()->addDays(20),
            'status' => 'active',
            'is_opening_fee_paid' => true,
            'category_id' => $category->id,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->from("/campaigns/{$campaign->id}/collaborators")
            ->post("/campaigns/{$campaign->id}/collaborators", ['email' => 'missing-user@example.org'])
            ->assertSessionHasErrors(['email']);

        $this->actingAs($owner)
            ->from("/campaigns/{$campaign->id}/collaborators")
            ->post("/campaigns/{$campaign->id}/collaborators", ['email' => $owner->email])
            ->assertSessionHasErrors(['email']);
    }
}

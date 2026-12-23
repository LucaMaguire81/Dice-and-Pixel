<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US50CampaignOpeningFeeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_creator_can_save_campaign_as_unpaid_draft_and_redirect_to_opening_fee_page(): void
    {
        $creator = User::findOrFail(2);
        $category = Category::firstOrFail();

        $response = $this->actingAs($creator)->post('/campaigns', [
            'title' => 'Draft Opening Fee Quest',
            'description' => 'Saved as a draft before paying the opening fee.',
            'category_id' => $category->id,
            'goal' => 2000.00,
            'deadline' => now()->addDays(20)->format('Y-m-d\TH:i'),
            'save_as_draft' => '1',
        ]);

        $campaign = Campaign::where('title', 'Draft Opening Fee Quest')->firstOrFail();

        $response->assertRedirect(route('campaigns.openingFee.show', $campaign->id));
        $this->assertSame('archived', $campaign->status);
        $this->assertFalse((bool) $campaign->is_opening_fee_paid);
        $this->assertSame(100.00, $campaign->openingFeeAmount());

        $this->actingAs($creator)
            ->get("/users/{$creator->id}/campaigns")
            ->assertOk()
            ->assertSee('Fee pending')
            ->assertSee(route('campaigns.openingFee.show', $campaign->id), false)
            ->assertDontSee('Pay Fee');

        $this->get(route('campaigns.show', $campaign->id))->assertOk()->assertSee(route('campaigns.openingFee.show', $campaign->id), false);
    }

    public function test_guest_and_non_owner_cannot_access_or_pay_opening_fee(): void
    {
        $creator = User::findOrFail(2);
        $otherUser = User::findOrFail(4);
        $category = Category::firstOrFail();

        $campaign = Campaign::create([
            'title' => 'Private Draft Campaign',
            'description' => 'Unpaid draft owned by creator 1.',
            'goal' => 1000.00,
            'deadline' => now()->addDays(15),
            'status' => 'archived',
            'is_opening_fee_paid' => false,
            'category_id' => $category->id,
            'user_id' => $creator->id,
        ]);

        $this->get("/campaigns/{$campaign->id}/opening-fee")->assertRedirect('/login');
        $this->post("/campaigns/{$campaign->id}/opening-fee", ['confirm_opening_fee' => '1'])->assertRedirect('/login');

        $this->actingAs($otherUser)->get("/campaigns/{$campaign->id}/opening-fee")->assertForbidden();
        $this->actingAs($otherUser)
            ->post("/campaigns/{$campaign->id}/opening-fee", ['confirm_opening_fee' => '1'])
            ->assertForbidden();
    }

    public function test_creator_can_pay_opening_fee_and_activate_campaign(): void
    {
        $creator = User::findOrFail(2);
        $category = Category::firstOrFail();

        $campaign = Campaign::create([
            'title' => 'Ready To Publish Game',
            'description' => 'Waiting for opening fee payment.',
            'goal' => 10000.00,
            'deadline' => now()->addDays(30),
            'status' => 'archived',
            'is_opening_fee_paid' => false,
            'category_id' => $category->id,
            'user_id' => $creator->id,
        ]);

        $this->actingAs($creator)
            ->get("/campaigns/{$campaign->id}/opening-fee")
            ->assertOk()
            ->assertSee('250.00 EUR')
            ->assertSee('Pay Opening Fee');

        $this->actingAs($creator)
            ->from("/campaigns/{$campaign->id}/opening-fee")
            ->post("/campaigns/{$campaign->id}/opening-fee", [])
            ->assertRedirect("/campaigns/{$campaign->id}/opening-fee")
            ->assertSessionHasErrors(['confirm_opening_fee']);

        $response = $this->actingAs($creator)
            ->post("/campaigns/{$campaign->id}/opening-fee", ['confirm_opening_fee' => '1']);

        $response->assertRedirect("/campaigns/{$campaign->id}");
        $campaign->refresh();
        $this->assertTrue((bool) $campaign->is_opening_fee_paid);
        $this->assertSame('active', $campaign->status);
    }

    public function test_opening_fee_cannot_be_paid_on_suspended_campaign_and_admin_guard_respects_fee_status(): void
    {
        $creator = User::findOrFail(2);
        $admin = User::findOrFail(1);
        $category = Category::firstOrFail();

        $unpaid = Campaign::create([
            'title' => 'Suspended Unpaid Campaign',
            'description' => 'Suspended before paying.',
            'goal' => 50.00,
            'deadline' => now()->addDays(15),
            'status' => 'suspended',
            'is_opening_fee_paid' => false,
            'category_id' => $category->id,
            'user_id' => $creator->id,
        ]);

        $this->assertSame(5.00, $unpaid->openingFeeAmount());

        $this->actingAs($creator)
            ->get("/campaigns/{$unpaid->id}/opening-fee")
            ->assertRedirect("/campaigns/{$unpaid->id}")
            ->assertSessionHasErrors(['status']);

        $this->actingAs($creator)
            ->post("/campaigns/{$unpaid->id}/opening-fee", ['confirm_opening_fee' => '1'])
            ->assertRedirect("/campaigns/{$unpaid->id}")
            ->assertSessionHasErrors(['status']);

        $this->actingAs($admin)
            ->put("/admin/campaigns/{$unpaid->id}/status", ['status' => 'active'])
            ->assertSessionHasErrors(['status']);
    }
}

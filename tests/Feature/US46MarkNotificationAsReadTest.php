<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class US46MarkNotificationAsReadTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Guests are redirected to login when attempting to mark notifications as read.
     */
    public function test_guest_is_redirected_when_marking_notifications_as_read(): void
    {
        $this->post('/notifications/1/read')
            ->assertStatus(302)
            ->assertRedirect('/login');

        $this->post('/users/2/notifications/read-all')
            ->assertStatus(302)
            ->assertRedirect('/login');
    }

    /**
     * Users cannot mark another user's notification or bulk-mark another user's feed.
     */
    public function test_non_owner_cannot_mark_another_users_notifications_as_read(): void
    {
        $owner = User::findOrFail(2);
        $other = User::findOrFail(4);

        $notification = Notification::create([
            'date' => now(),
            'is_read' => false,
            'type' => 'contribution',
            'user_id' => $owner->id,
            'campaign_id' => 1,
        ]);

        $this->actingAs($other)
            ->post("/notifications/{$notification->id}/read")
            ->assertForbidden();

        $this->actingAs($other)
            ->post("/users/{$owner->id}/notifications/read-all")
            ->assertForbidden();

        $this->assertDatabaseHas('notification', [
            'id' => $notification->id,
            'is_read' => false,
        ]);
    }

    /**
     * Owner can mark a single notification as read via HTML form and repeat safely.
     */
    public function test_owner_can_mark_single_notification_as_read(): void
    {
        $owner = User::findOrFail(4);

        $notification = Notification::create([
            'date' => now(),
            'is_read' => false,
            'type' => 'campaignUpdate',
            'user_id' => $owner->id,
            'campaign_id' => 1,
        ]);

        $response = $this->actingAs($owner)->post("/notifications/{$notification->id}/read");

        $response->assertStatus(302);
        $response->assertRedirect("/users/{$owner->id}/notifications");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('notification', [
            'id' => $notification->id,
            'is_read' => true,
        ]);

        // Repeating the request stays idempotent without errors.
        $this->actingAs($owner)
            ->post("/notifications/{$notification->id}/read")
            ->assertStatus(302)
            ->assertRedirect("/users/{$owner->id}/notifications");
    }

    /**
     * Single mark-as-read returns JSON with updated notification and unread_count for AJAX.
     */
    public function test_owner_can_mark_single_notification_as_read_via_ajax(): void
    {
        $owner = User::findOrFail(7);
        $baselineUnread = $owner->unreadNotificationsCount();

        $first = Notification::create([
            'date' => now(),
            'is_read' => false,
            'type' => 'comment',
            'user_id' => $owner->id,
            'campaign_id' => 4,
        ]);

        Notification::create([
            'date' => now()->subMinute(),
            'is_read' => false,
            'type' => 'contribution',
            'user_id' => $owner->id,
            'campaign_id' => 4,
        ]);

        $response = $this->actingAs($owner)->postJson("/notifications/{$first->id}/read");

        $response->assertOk();
        $response->assertJsonPath('notification.id', $first->id);
        $response->assertJsonPath('notification.is_read', true);
        $response->assertJsonPath('unread_count', $baselineUnread + 1);
    }

    /**
     * Owner can mark all unread notifications as read via HTML and JSON without
     * affecting other users' unread notifications.
     */
    public function test_owner_can_mark_all_notifications_as_read_in_isolation(): void
    {
        $owner = User::findOrFail(7);
        $other = User::findOrFail(2);
        $baselineUnread = $owner->unreadNotificationsCount();

        $ownerFirst = Notification::create([
            'date' => now(),
            'is_read' => false,
            'type' => 'comment',
            'user_id' => $owner->id,
            'campaign_id' => 4,
        ]);
        $ownerSecond = Notification::create([
            'date' => now()->subMinute(),
            'is_read' => false,
            'type' => 'contribution',
            'user_id' => $owner->id,
            'campaign_id' => 4,
        ]);
        $otherUnread = Notification::create([
            'date' => now(),
            'is_read' => false,
            'type' => 'contribution',
            'user_id' => $other->id,
            'campaign_id' => 1,
        ]);

        $response = $this->actingAs($owner)->postJson("/users/{$owner->id}/notifications/read-all");

        $response->assertOk();
        $response->assertJsonPath('updated', $baselineUnread + 2);
        $response->assertJsonPath('unread_count', 0);

        $this->assertDatabaseHas('notification', ['id' => $ownerFirst->id, 'is_read' => true]);
        $this->assertDatabaseHas('notification', ['id' => $ownerSecond->id, 'is_read' => true]);
        $this->assertDatabaseHas('notification', ['id' => $otherUnread->id, 'is_read' => false]);
    }

    /**
     * Notifications page renders Mark as read controls only while unread items exist.
     */
    public function test_notifications_page_shows_and_hides_mark_as_read_controls(): void
    {
        $owner = User::findOrFail(7);

        $unread = Notification::create([
            'date' => now(),
            'is_read' => false,
            'type' => 'comment',
            'user_id' => $owner->id,
            'campaign_id' => 4,
        ]);

        $pageBefore = $this->actingAs($owner)->get("/users/{$owner->id}/notifications");
        $pageBefore->assertOk();
        $pageBefore->assertSee('Mark all as read');
        $pageBefore->assertSee('Mark as read');

        $this->actingAs($owner)->post("/notifications/{$unread->id}/read");

        $pageAfter = $this->actingAs($owner)->get("/users/{$owner->id}/notifications");
        $pageAfter->assertOk();
        $pageAfter->assertDontSee('Mark all as read');
        $pageAfter->assertDontSee(route('notifications.read', $unread->id), false);
    }
}

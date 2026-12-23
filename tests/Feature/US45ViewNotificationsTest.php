<?php

namespace Tests\Feature;

use App\Events\NotificationCreated;
use App\Models\Campaign;
use App\Models\Notification;
use App\Models\User;
use App\Support\NotificationDispatcher;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class US45ViewNotificationsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Guests are redirected to login from both HTML and JSON notification routes.
     */
    public function test_guest_is_redirected_from_notifications(): void
    {
        $this->get('/users/2/notifications')
            ->assertStatus(302)
            ->assertRedirect('/login');

        $this->get('/api/users/2/notifications')
            ->assertStatus(302)
            ->assertRedirect('/login');
    }

    /**
     * Users cannot view another user's notifications page or JSON feed.
     */
    public function test_user_cannot_view_another_users_notifications(): void
    {
        $viewer = User::findOrFail(4);

        $this->actingAs($viewer)
            ->get('/users/2/notifications')
            ->assertForbidden();

        $this->actingAs($viewer)
            ->getJson('/api/users/2/notifications')
            ->assertForbidden();
    }

    /**
     * Authenticated owner sees their notifications list and navbar unread badge.
     */
    public function test_owner_sees_notifications_and_unread_badge(): void
    {
        $owner = User::findOrFail(2);
        $unreadCount = $owner->unreadNotificationsCount();

        $response = $this->actingAs($owner)->get("/users/{$owner->id}/notifications");

        $response->assertOk();
        $response->assertSee('Notifications');
        $response->assertSee('id="nav-notifications-badge"', false);
        $response->assertSee('aria-label="Notifications ('.$unreadCount.' unread)"', false);
        $response->assertSee('Neon Depths');
    }

    /**
     * Notifications can be filtered by read status and type.
     */
    public function test_notifications_can_be_filtered_by_status_and_type(): void
    {
        $owner = User::findOrFail(4);

        $unread = Notification::create([
            'date' => now(),
            'is_read' => false,
            'type' => 'campaignUpdate',
            'user_id' => $owner->id,
            'campaign_id' => 1,
        ]);

        $read = Notification::create([
            'date' => now()->subDay(),
            'is_read' => true,
            'type' => 'campaignStatus',
            'user_id' => $owner->id,
            'campaign_id' => 2,
        ]);

        $unreadPage = $this->actingAs($owner)
            ->get("/users/{$owner->id}/notifications?status=unread&type=campaignUpdate");
        $unreadPage->assertOk();
        $unreadPage->assertSee($unread->message());
        $unreadPage->assertDontSee($read->message());

        $readPage = $this->actingAs($owner)
            ->get("/users/{$owner->id}/notifications?status=read&type=campaignStatus");
        $readPage->assertOk();
        $readPage->assertSee($read->message());
        $readPage->assertDontSee($unread->message());
    }

    /**
     * JSON API returns unread_count and formatted notification payloads.
     */
    public function test_notifications_api_returns_unread_count_and_payloads(): void
    {
        $owner = User::findOrFail(2);

        $response = $this->actingAs($owner)->getJson("/api/users/{$owner->id}/notifications");

        $response->assertOk();
        $response->assertJsonStructure([
            'unread_count',
            'notifications' => [
                '*' => ['id', 'type', 'type_label', 'message', 'is_read', 'date', 'campaign_id', 'url'],
            ],
        ]);
        $this->assertSame($owner->unreadNotificationsCount(), $response->json('unread_count'));
    }

    /**
     * Empty state renders cleanly for a user with no notifications.
     */
    public function test_empty_state_renders_when_user_has_no_notifications(): void
    {
        $user = User::findOrFail(7);

        $this->actingAs($user)
            ->get("/users/{$user->id}/notifications")
            ->assertOk()
            ->assertSee('You do not have any notifications yet.');
    }

    /**
     * NotificationDispatcher persists the notification and dispatches NotificationCreated
     * targeting the recipient's private Pusher channel.
     */
    public function test_notification_dispatcher_persists_and_broadcasts_event(): void
    {
        Event::fake([NotificationCreated::class]);

        $campaign = Campaign::findOrFail(1);
        $recipient = User::findOrFail(4);

        $notification = NotificationDispatcher::dispatch('campaignUpdate', $recipient->id, $campaign->id);

        $this->assertDatabaseHas('notification', [
            'id' => $notification->id,
            'type' => 'campaignUpdate',
            'user_id' => $recipient->id,
            'campaign_id' => $campaign->id,
            'is_read' => false,
        ]);

        Event::assertDispatched(NotificationCreated::class, function (NotificationCreated $event) use ($notification, $recipient): bool {
            $channels = $event->broadcastOn();

            return $event instanceof ShouldBroadcast
                && $event->afterCommit === true
                && $event->notification->id === $notification->id
                && $channels[0]->name === 'private-user.'.$recipient->id
                && $event->broadcastAs() === 'notification.created';
        });
    }

    /**
     * Report broadcast payloads resolve to the admin reports panel when addressed to an admin.
     */
    public function test_admin_report_broadcast_payload_uses_reports_route(): void
    {
        $admin = User::findOrFail(1);
        $campaign = Campaign::findOrFail(1);

        $notification = Notification::create([
            'date' => now(),
            'is_read' => false,
            'type' => 'report',
            'user_id' => $admin->id,
            'campaign_id' => $campaign->id,
        ]);

        $event = new NotificationCreated($notification);
        $payload = $event->broadcastWith();

        $this->assertSame(route('admin.reports.index'), $payload['url']);
    }

    /**
     * The Pusher channel authorization only grants the recipient's own private user channel,
     * which is what keeps other users from subscribing to someone else's notifications.
     */
    public function test_broadcasting_authorization_only_allows_the_own_private_user_channel(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.app_id' => 'test-app',
        ]);

        // Channel definitions are registered on the connection resolved at boot
        // time ("log" in tests), so load the real file onto the Pusher connection
        // before exercising the authorization endpoint.
        require base_path('routes/channels.php');

        $user = User::findOrFail(4);

        $this->actingAs($user)
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'private-user.'.$user->id,
                'socket_id' => '1234.5678',
            ])
            ->assertOk()
            ->assertJsonStructure(['auth']);

        $otherUser = User::findOrFail(3);

        $this->actingAs($user)
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'private-user.'.$otherUser->id,
                'socket_id' => '1234.5678',
            ])
            ->assertForbidden();
    }
}

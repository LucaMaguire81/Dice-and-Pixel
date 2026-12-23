<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * US45: Display the authenticated user's notifications with optional status/type filters.
     */
    public function index(Request $request, User $user): View
    {
        Gate::authorize('viewOwn', [Notification::class, $user]);

        $rawStatus = (string) $request->query('status', '');
        $selectedStatus = in_array($rawStatus, ['unread', 'read'], true) ? $rawStatus : null;

        $rawType = (string) $request->query('type', '');
        $selectedType = in_array($rawType, Notification::TYPES, true) ? $rawType : null;

        $notifications = $user->appNotifications()
            ->with('campaign')
            ->when($selectedStatus === 'unread', fn ($query) => $query->where('is_read', false))
            ->when($selectedStatus === 'read', fn ($query) => $query->where('is_read', true))
            ->when($selectedType !== null, fn ($query) => $query->where('type', $selectedType))
            ->paginate(15)
            ->withQueryString();

        return view('pages.notifications', [
            'owner' => $user,
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotificationsCount(),
            'totalCount' => $user->appNotifications()->count(),
            'selectedStatus' => $selectedStatus,
            'selectedType' => $selectedType,
            'types' => Notification::TYPES,
            'typeLabels' => collect(Notification::TYPES)->mapWithKeys(
                fn (string $type): array => [$type => (new Notification(['type' => $type]))->typeLabel()]
            )->all(),
        ]);
    }

    /**
     * US45: Return the authenticated user's notifications and unread count as JSON.
     */
    public function apiIndex(Request $request, User $user): JsonResponse
    {
        Gate::authorize('viewOwn', [Notification::class, $user]);

        $rawStatus = (string) $request->query('status', '');
        $selectedStatus = in_array($rawStatus, ['unread', 'read'], true) ? $rawStatus : null;

        $rawType = (string) $request->query('type', '');
        $selectedType = in_array($rawType, Notification::TYPES, true) ? $rawType : null;

        $items = $user->appNotifications()
            ->with('campaign')
            ->when($selectedStatus === 'unread', fn ($query) => $query->where('is_read', false))
            ->when($selectedStatus === 'read', fn ($query) => $query->where('is_read', true))
            ->when($selectedType !== null, fn ($query) => $query->where('type', $selectedType))
            ->limit(30)
            ->get();

        return response()->json([
            'unread_count' => $user->unreadNotificationsCount(),
            'notifications' => $items->map(
                fn (Notification $notification): array => $notification->toPayload($user)
            )->values(),
        ], 200);
    }

    /**
     * US46: Mark a single notification as read for its owner.
     */
    public function markAsRead(Request $request, Notification $notification): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $notification);

        if (! $notification->is_read) {
            $notification->is_read = true;
            $notification->save();
        }

        $viewer = $request->user();
        $unreadCount = $viewer->unreadNotificationsCount();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Notification marked as read.',
                'notification' => $notification->loadMissing('campaign')->toPayload($viewer),
                'unread_count' => $unreadCount,
            ], 200);
        }

        return redirect()
            ->route('users.notifications', $viewer->id)
            ->withSuccess('Notification marked as read.');
    }

    /**
     * US46: Mark all unread notifications for the authenticated owner as read.
     */
    public function markAllAsRead(Request $request, User $user): RedirectResponse|JsonResponse
    {
        Gate::authorize('markAllAsRead', [Notification::class, $user]);

        $updated = Notification::query()
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $message = $updated > 0
            ? 'All notifications marked as read.'
            : 'All notifications are already read.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'updated' => $updated,
                'unread_count' => 0,
            ], 200);
        }

        return redirect()
            ->route('users.notifications', $user->id)
            ->withSuccess($message);
    }
}

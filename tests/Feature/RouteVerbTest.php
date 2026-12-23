<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Guards the HTTP verb table fixed after the teacher review: state changes that
 * edit or remove a resource use PUT and DELETE, while pure actions stay POST.
 *
 * R503 sits with the PUT routes because main already switched the moderation
 * status update from POST to PUT; this test follows the routes as merged.
 *
 * Route names never changed, so views and tests keep using route().
 */
class RouteVerbTest extends TestCase
{
    /**
     * Resource updates and deletions use PUT and DELETE.
     */
    public function test_updates_and_deletions_use_put_and_delete(): void
    {
        $expected = [
            'campaigns.update' => ['PUT', 'campaigns/{campaign}'],
            'campaigns.archive' => ['PUT', 'campaigns/{campaign}/archive'],
            'campaigns.destroy' => ['DELETE', 'campaigns/{campaign}'],
            'campaigns.media.destroy' => ['DELETE', 'campaigns/{campaign}/media/{media}'],
            'users.update' => ['PUT', 'users/{user}'],
            'users.following.digest' => ['PUT', 'users/{user}/following/digest'],
            'users.destroy' => ['DELETE', 'users/{user}'],
            'admin.campaigns.delete' => ['DELETE', 'admin/campaigns/{campaign}'],
            'admin.categories.update' => ['PUT', 'admin/categories/{category}'],
            'admin.categories.destroy' => ['DELETE', 'admin/categories/{category}'],
            'admin.users.update' => ['PUT', 'admin/users/{user}'],
            'admin.users.delete' => ['DELETE', 'admin/users/{user}'],
            'admin.campaigns.status' => ['PUT', 'admin/campaigns/{campaign}/status'],
        ];

        foreach ($expected as $name => [$verb, $uri]) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Missing route [{$name}].");
            $this->assertSame($verb, $route->methods()[0], "Route [{$name}] must use {$verb}.");
            $this->assertSame($uri, $route->uri(), "Route [{$name}] must point at {$uri}.");
        }
    }

    /**
     * Actions without a resource to edit stay POST.
     */
    public function test_action_endpoints_stay_post(): void
    {
        $postOnly = [
            'logout',
            'appeals.store',
            'campaigns.store',
            'campaigns.updates.store',
            'campaigns.contributions.store',
            'campaigns.contributions.nonMonetary',
            'campaigns.comments.store',
            'campaigns.follow',
            'campaigns.unfollow',
            'campaigns.reports.store',
            'contributions.visibility',
            'notifications.read',
            'users.notifications.readAll',
            'admin.reports.review',
            'admin.appeals.review',
            'admin.categories.store',
            'admin.users.store',
            'admin.users.block',
            'admin.users.unblock',
            'password.email',
            'password.update',
        ];

        foreach ($postOnly as $name) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Missing route [{$name}].");
            $this->assertSame(['POST'], array_values(array_diff($route->methods(), ['HEAD'])), "Route [{$name}] must stay POST.");
        }

        // The login and register forms are named on their GET routes, so the
        // matching POST handlers are checked by URI.
        foreach (['login', 'register'] as $uri) {
            $verbs = [];

            foreach (Route::getRoutes() as $route) {
                if ($route->uri() === $uri) {
                    $verbs = array_merge($verbs, array_diff($route->methods(), ['HEAD']));
                }
            }

            sort($verbs);
            $this->assertSame(['GET', 'POST'], $verbs, "URI [{$uri}] must accept GET and POST only.");
        }
    }
}

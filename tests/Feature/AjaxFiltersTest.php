<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AjaxFiltersTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_filter_pages_expose_ajax_hooks_and_support_xhr_filtering(): void
    {
        $admin = User::findOrFail(1);
        DB::table('account_appeal')->insert([
            ['user_id' => 11, 'message' => 'Pending appeal for AJAX filter test', 'status' => 'pending'],
            ['user_id' => 11, 'message' => 'Rejected appeal for AJAX filter test', 'status' => 'rejected'],
        ]);

        $pages = [
            ['/admin/users', 'admin-users-results', '/admin/users?q=backer%40diceandpixel.pt&role=user&status=active', 'backer@diceandpixel.pt', 'creator1@diceandpixel.pt'],
            ['/admin/campaigns', 'admin-campaigns-results', '/admin/campaigns?status=active', 'Neon Depths', 'Pixel Arena'],
            ['/admin/reports', 'admin-reports-results', '/admin/reports?status=pending', 'The campaign page has misleading information.', 'Reported by mistake. The campaign looks fine.'],
            ['/admin/appeals', 'admin-appeals-results', '/admin/appeals?status=pending', 'Pending appeal for AJAX filter test', 'Rejected appeal for AJAX filter test'],
        ];

        foreach ($pages as [$url, $targetId, $xhrUrl, $included, $excluded]) {
            $page = $this->actingAs($admin)->get($url);
            $page->assertOk()
                ->assertSee('data-ajax-filter-form', false)
                ->assertSee('data-ajax-filter-target="'.$targetId.'"', false)
                ->assertSee('id="'.$targetId.'"', false)
                ->assertSee('data-ajax-filter-reset', false);

            $xhr = $this->actingAs($admin)
                ->withHeader('X-Requested-With', 'XMLHttpRequest')
                ->get($xhrUrl);

            $xhr->assertOk()
                ->assertSee('id="'.$targetId.'"', false)
                ->assertSee($included)
                ->assertDontSee($excluded);

            $this->actingAs(User::findOrFail(4))
                ->get($xhrUrl)
                ->assertForbidden();
        }
    }

    public function test_creator_comments_and_participating_updates_expose_ajax_hooks_and_support_xhr_filtering(): void
    {
        $creator = User::findOrFail(2);
        $backer = User::findOrFail(4);

        $commentsPage = $this->actingAs($creator)->get("/users/{$creator->id}/comments");
        $commentsPage->assertOk()
            ->assertSee('data-ajax-filter-form', false)
            ->assertSee('data-ajax-filter-target="creator-comments-results"', false)
            ->assertSee('id="creator-comments-results"', false);

        $commentsXhr = $this->actingAs($creator)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get("/users/{$creator->id}/comments?campaign=1");
        $commentsXhr->assertOk()
            ->assertSee('id="creator-comments-results"', false)
            ->assertSee('Looks great! The pixel art really stands out.');

        $this->actingAs($creator)->get("/users/{$creator->id}/comments?campaign=2")->assertNotFound();
        $this->actingAs($backer)->get("/users/{$creator->id}/comments?campaign=1")->assertForbidden();

        $updatesPage = $this->actingAs($backer)->get("/users/{$backer->id}/updates");
        $updatesPage->assertOk()
            ->assertSee('data-ajax-filter-form', false)
            ->assertSee('data-ajax-filter-target="participating-updates-results"', false)
            ->assertSee('id="participating-updates-results"', false);

        $updatesXhr = $this->actingAs($backer)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get("/users/{$backer->id}/updates?campaign=1");
        $updatesXhr->assertOk()
            ->assertSee('id="participating-updates-results"', false)
            ->assertSee('Stretch goal announced')
            ->assertDontSee('Rulebook preview');

        $this->actingAs($backer)->get("/users/{$backer->id}/updates?campaign=4")->assertNotFound();
        $this->actingAs($creator)->get("/users/{$backer->id}/updates?campaign=1")->assertForbidden();
    }
    public function test_my_contributions_visibility_links_and_ajax_responses(): void
    {
        $rui = User::findOrFail(10);
        $url = "/users/{$rui->id}/contributions";

        $this->actingAs($rui)->get($url)
            ->assertOk()
            ->assertSee('data-ajax-filter-nav', false)
            ->assertSee('data-ajax-filter-target="my-contributions-results"', false)
            ->assertSee('data-ajax-filter-sync="contribution-visibility-filters"', false)
            ->assertSee('data-ajax-filter-link', false);

        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get($url.'?visibility=anonymous')
            ->assertOk()
            ->assertSee('id="my-contributions-results"', false)
            ->assertSee('100.00 EUR')
            ->assertDontSee('1,200.00 EUR');

        $this->get($url.'?visibility=public')
            ->assertOk()
            ->assertSee('1,200.00 EUR')
            ->assertDontSee('100.00 EUR');

        $this->get($url)->assertOk()
            ->assertSee('100.00 EUR')
            ->assertSee('1,200.00 EUR');

        $this->actingAs(User::findOrFail(4))
            ->get($url.'?visibility=anonymous')
            ->assertForbidden();
    }

    public function test_catalogue_exposes_ajax_search_and_reset(): void
    {
        $this->get('/campaigns?sort=popular')
            ->assertOk()
            ->assertSee('data-api-url=', false)
            ->assertSee('data-catalogue-reset', false);
    }

}

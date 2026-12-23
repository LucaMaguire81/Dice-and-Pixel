<?php

namespace Tests\Feature;

use Tests\TestCase;

class US13FeaturesTest extends TestCase
{
    /**
     * R508 (PUB): the Main Features page is reachable without authentication.
     */
    public function test_guest_can_see_the_main_features_page(): void
    {
        $response = $this->get('/features');

        $response->assertStatus(200);
        $response->assertSee('Main features');
    }

    /**
     * R508: the page lists every headline feature of the platform.
     */
    public function test_features_page_lists_the_main_features(): void
    {
        $response = $this->get('/features');

        $response->assertStatus(200);
        $response->assertSee('Discover campaigns');
        $response->assertSee('Search and filter');
        $response->assertSee('Create your own campaign');
        $response->assertSee('Contribute your way');
        $response->assertSee('Follow and get notified');
        $response->assertSee('Comment and discuss');
        $response->assertSee('Track your activity');
        $response->assertSee('Safe and moderated');
    }

    /**
     * R508: guests are invited to register or sign in from the page.
     */
    public function test_features_page_shows_a_call_to_action_to_guests(): void
    {
        $response = $this->get('/features');

        $response->assertStatus(200);
        $response->assertSee('href="'.route('register').'"', false);
        $response->assertSee('href="'.route('login').'"', false);
    }

    /**
     * R508: the page is linked from the main navigation on every page.
     */
    public function test_features_page_is_linked_from_the_main_navigation(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('href="'.route('features').'"', false);
        $response->assertSee('>Features</a>', false);
    }
}

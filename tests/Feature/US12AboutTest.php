<?php

namespace Tests\Feature;

use Tests\TestCase;

class US12AboutTest extends TestCase
{
    /**
     * R507 (PUB): the About page is reachable without authentication.
     */
    public function test_guest_can_see_the_about_page(): void
    {
        $response = $this->get('/about');

        $response->assertStatus(200);
        $response->assertSee('About Dice & Pixel');
    }

    /**
     * R507: the page describes what the platform is and how it works.
     */
    public function test_about_page_describes_the_platform(): void
    {
        $response = $this->get('/about');

        $response->assertStatus(200);
        $response->assertSee('crowdfunding platform for the independent game community');
        $response->assertSee('Our mission');
        $response->assertSee('How it works');
    }

    /**
     * R507: the page presents the team that built the platform.
     */
    public function test_about_page_lists_the_creators(): void
    {
        $response = $this->get('/about');

        $response->assertStatus(200);
        $response->assertSee('Who we are');
        $response->assertSee('Gustavo Neto Pinho');
        $response->assertSee('Lucas Almeida e Silva Tavares');
        $response->assertSee('Pedro Mestre Ribeiro');
        $response->assertSee('Vasco Cabral Rodrigues Cunha Correia');
    }

    /**
     * R507: the About page is linked from the main navigation on every page.
     */
    public function test_about_page_is_linked_from_the_main_navigation(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('href="'.route('about').'"', false);
        $response->assertSee('>About</a>', false);
    }
}

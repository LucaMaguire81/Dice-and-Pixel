<?php

namespace Tests\Feature;

use Tests\TestCase;

class US14FaqTest extends TestCase
{
    /**
     * R509 (PUB): the FAQ page is reachable without authentication.
     */
    public function test_guest_can_see_the_faq_page(): void
    {
        $response = $this->get('/faq');

        $response->assertStatus(200);
        $response->assertSee('Frequently asked questions');
    }

    /**
     * R509: the page answers the most common questions about the platform.
     */
    public function test_faq_page_lists_the_questions_and_answers(): void
    {
        $response = $this->get('/faq');

        $response->assertStatus(200);
        $response->assertSee('What is Dice & Pixel?');
        $response->assertSee('How do I create a campaign?');
        $response->assertSee('Can I change the goal or deadline later?');
        $response->assertSee('Which payment methods are supported?');
        $response->assertSee('Can I support a campaign without paying?');
        $response->assertSee('How do I report abusive content?');
        $response->assertSee('processed through Stripe');
    }

    /**
     * R509: the page is linked from the main navigation on every page.
     */
    public function test_faq_page_is_linked_from_the_main_navigation(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('href="'.route('faq').'"', false);
        $response->assertSee('>FAQ</a>', false);
    }
}

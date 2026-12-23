<?php

namespace Tests\Feature;

use Tests\TestCase;

class US15ContactsTest extends TestCase
{
    /**
     * R510 (PUB): the Contacts page is reachable without authentication.
     */
    public function test_guest_can_see_the_contacts_page(): void
    {
        $response = $this->get('/contacts');

        $response->assertStatus(200);
        $response->assertSee('Contacts');
    }

    /**
     * R510: the page lists the contacts of every platform creator.
     */
    public function test_contacts_page_lists_the_team_addresses(): void
    {
        $response = $this->get('/contacts');

        $response->assertStatus(200);
        $response->assertSee('Gustavo Neto Pinho');
        $response->assertSee('Lucas Almeida e Silva Tavares');
        $response->assertSee('Pedro Mestre Ribeiro');
        $response->assertSee('Vasco Cabral Rodrigues Cunha Correia');
        $response->assertSee('up202407098@up.pt');
        $response->assertSee('up202407709@up.pt');
        $response->assertSee('up202400103@up.pt');
        $response->assertSee('up202405343@up.pt');
    }

    /**
     * R510: the addresses are clickable mailto links.
     */
    public function test_contacts_page_has_mailto_links(): void
    {
        $response = $this->get('/contacts');

        $response->assertStatus(200);
        $response->assertSee('mailto:up202407709@up.pt', false);
    }

    /**
     * R510: the page is linked from the main navigation on every page.
     */
    public function test_contacts_page_is_linked_from_the_main_navigation(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('href="'.route('contacts').'"', false);
        $response->assertSee('>Contacts</a>', false);
    }
}

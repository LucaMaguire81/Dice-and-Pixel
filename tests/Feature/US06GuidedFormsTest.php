<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * US06 — Guided forms.
 *
 * Verifies that the main forms expose input placeholders, contextual help and
 * contextual error messages linked to the field through ARIA attributes.
 */
class US06GuidedFormsTest extends TestCase
{
    use DatabaseTransactions;

    // ---------------------------------------------------------------------
    // Sign in
    // ---------------------------------------------------------------------

    public function test_login_form_shows_placeholders_and_contextual_help(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('data-guided-form', false);
        $response->assertSee('placeholder="you@example.com"', false);
        $response->assertSee('Use the e-mail address you registered with.');
        $response->assertSee('Forgot password?');
        $response->assertSee('Did you forget it? Use the recovery link above.');
        $response->assertSee('id="field-email-help"', false);
        $response->assertSee('aria-describedby="field-email-help"', false);
        $response->assertSee('(required)', false);
    }

    public function test_invalid_login_shows_contextual_error_beside_the_field(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'not-an-email',
            'password' => 'short',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);

        $page = $this->get('/login');

        $page->assertSee('We could not sign you in. Check the details below.');
        $page->assertSee('dp-form-summary', false);
        $page->assertSee('Enter a valid e-mail address, like name@example.com.');
        $page->assertSee('id="field-email-error"', false);
        $page->assertSee('aria-invalid="true"', false);
        $page->assertSee('field-email-error', false);
    }

    // ---------------------------------------------------------------------
    // Create account
    // ---------------------------------------------------------------------

    public function test_register_form_guides_each_field(): void
    {
        $response = $this->get('/register');

        $response->assertOk();
        $response->assertSee('placeholder="e.g. Alex Mercer"', false);
        $response->assertSee('This is the name other backers and creators will see.');
        $response->assertSee('placeholder="At least 8 characters"', false);
        $response->assertSee('Use 8 or more characters and avoid a password you use elsewhere.');
        $response->assertSee('Type the same password so we can catch typos.');
        $response->assertSee('id="field-password_confirmation-help"', false);
    }

    public function test_invalid_registration_restores_input_and_shows_field_errors(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Guided Tester',
            'email' => 'guided@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);

        $page = $this->get('/register');

        $page->assertSee('We could not create your account yet. Check the details below.');
        $page->assertSee('value="Guided Tester"', false);
        $page->assertSee('value="guided@example.com"', false);
        $page->assertSee('id="field-password-error"', false);
    }

    // ---------------------------------------------------------------------
    // Create / edit campaign
    // ---------------------------------------------------------------------

    public function test_campaign_create_form_shows_placeholders_and_help(): void
    {
        $user = User::findOrFail(2);

        $response = $this->actingAs($user)->get('/campaigns/create');

        $response->assertOk();
        $response->assertSee('placeholder="e.g. Moonlit Manor"', false);
        $response->assertSee('A clear, memorable game name');
        $response->assertSee('placeholder="e.g. 5000.00"', false);
        $response->assertSee('At least 0.01 EUR. You can only change it until the first contribution.');
        $response->assertSee('Choose today or a later date. Closes at midnight in Lisbon');
        $response->assertSee('What is the game about?');
        $response->assertSee('The campaign is only published once the opening fee is confirmed.');
    }

    public function test_invalid_campaign_creation_shows_contextual_messages(): void
    {
        $user = User::findOrFail(2);
        $category = Category::firstOrFail();

        $response = $this->actingAs($user)
            ->from('/campaigns/create')
            ->post('/campaigns', [
                'title' => '',
                'description' => '',
                'category_id' => $category->id,
                'goal' => 0,
                'deadline' => now()->subDay()->format('Y-m-d\TH:i'),
                'pay_opening_fee' => '1',
            ]);

        $response->assertRedirect('/campaigns/create');
        $response->assertSessionHasErrors(['title', 'description', 'goal', 'deadline']);

        $page = $this->actingAs($user)->get('/campaigns/create');

        $page->assertSee('Your campaign was not created yet. Check the highlighted fields.');
        $page->assertSee('Please fill in the campaign title.');
        $page->assertSee('The funding goal (EUR) must be greater than 0.');
        $page->assertSee('Choose today or a later date.');
        $page->assertSee('id="field-title-error"', false);
        $page->assertSee('id="field-goal-error"', false);
    }

    public function test_campaign_creation_requires_opening_fee_confirmation(): void
    {
        $user = User::findOrFail(2);
        $category = Category::firstOrFail();

        $response = $this->actingAs($user)
            ->from('/campaigns/create')
            ->post('/campaigns', [
                'title' => 'No Fee Campaign',
                'description' => 'This campaign must not be created without the fee confirmation.',
                'category_id' => $category->id,
                'goal' => 1000,
                'deadline' => now()->addDays(10)->format('Y-m-d\TH:i'),
            ]);

        $response->assertRedirect('/campaigns/create');
        $response->assertSessionHasErrors(['pay_opening_fee']);
        $this->assertDatabaseMissing('campaign', ['title' => 'No Fee Campaign']);

        $page = $this->actingAs($user)->get('/campaigns/create');

        $page->assertSee('Please confirm the opening fee payment.');
        $page->assertSee('id="pay_opening_fee-error"', false);
    }

    public function test_campaign_edit_form_keeps_guidance_for_locked_fields(): void
    {
        $owner = User::findOrFail(2);
        $campaign = $owner->campaigns()->firstOrFail();

        $response = $this->actingAs($owner)->get("/campaigns/{$campaign->id}/edit");

        $response->assertOk();
        $response->assertSee('placeholder="e.g. Moonlit Manor"', false);
        $response->assertSee('Pick the genre that best matches your game.');
    }

    // ---------------------------------------------------------------------
    // Profile
    // ---------------------------------------------------------------------

    public function test_profile_edit_form_shows_placeholders_and_help(): void
    {
        $user = User::findOrFail(4);

        $response = $this->actingAs($user)->get("/users/{$user->id}/edit");

        $response->assertOk();
        $response->assertSee('placeholder="Your display name"', false);
        $response->assertSee('Shown on your profile, comments and contributions');
        $response->assertSee('Optional and public. Leave it empty to hide your contact details.');
        $response->assertSee('JPG, PNG, WebP or GIF up to 2 MB. A square image works best.');
    }

    public function test_invalid_profile_update_shows_field_errors(): void
    {
        $user = User::findOrFail(4);

        $response = $this->actingAs($user)
            ->from("/users/{$user->id}/edit")
            ->put("/users/{$user->id}", [
                'name' => '',
                'photo' => 'not-a-file',
            ]);

        $response->assertRedirect("/users/{$user->id}/edit");
        $response->assertSessionHasErrors(['name', 'photo']);

        $page = $this->actingAs($user)->get("/users/{$user->id}/edit");

        $page->assertSee('Your profile was not saved yet. Check the details below.');
        $page->assertSee('Please fill in the name.');
        $page->assertSee('The profile photo must be an image file.');
        $page->assertSee('id="field-name-error"', false);
        $page->assertSee('id="field-photo-error"', false);
    }

    // ---------------------------------------------------------------------
    // Contribution, comment and campaign update
    // ---------------------------------------------------------------------

    public function test_contribution_amount_is_guided_and_errors_inline(): void
    {
        $backer = User::findOrFail(4);

        $form = $this->actingAs($backer)->get('/campaigns/1');
        $form->assertOk();
        $form->assertSee('placeholder="e.g. 25.00"', false);
        $form->assertSee('You will be redirected to Stripe to pay.');

        $this->actingAs($backer)
            ->from('/campaigns/1')
            ->post('/campaigns/1/contributions', ['amount' => 0])
            ->assertSessionHasErrors(['amount']);

        $page = $this->actingAs($backer)->get('/campaigns/1');
        $page->assertSee('The contribution amount (EUR) must be greater than 0.');
        $page->assertSee('id="contribution-amount-error"', false);
    }

    public function test_comment_and_campaign_update_forms_show_contextual_help(): void
    {
        $owner = User::findOrFail(2);
        $campaign = $owner->campaigns()->firstOrFail();

        $response = $this->actingAs($owner)->get("/campaigns/{$campaign->id}");

        $response->assertOk();
        $response->assertSee('placeholder="Share your thoughts about this campaign..."', false);
        $response->assertSee('Be respectful and stay on topic.');
        $response->assertSee('Followers will be notified.');
    }
}

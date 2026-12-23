<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class StaticPageController extends Controller
{
    /**
     * US12 / R507 / UI02: public page describing the platform and its creators.
     */
    public function about(): View
    {
        return view('pages.about', [
            'creators' => $this->creators(),
        ]);
    }

    /**
     * US13 / R508 / UI03: public page listing the main features of the platform.
     */
    public function features(): View
    {
        return view('pages.features', [
            'features' => $this->featuresList(),
        ]);
    }

    /**
     * The main features of Dice & Pixel, grouped in the order a visitor
     * usually discovers them.
     *
     * @return list<array{title: string, description: string}>
     */
    private function featuresList(): array
    {
        return [
            [
                'title' => 'Discover campaigns',
                'description' => 'Browse every public campaign with its goal, funding progress and deadline, and open a campaign to read the full pitch and its updates.',
            ],
            [
                'title' => 'Search and filter',
                'description' => 'Find games by keyword, category, status or deadline, and sort the results so the projects you care about show up first.',
            ],
            [
                'title' => 'Create your own campaign',
                'description' => 'Describe your game, set a funding goal and a deadline, pay the opening fee and publish the campaign. After the first contribution the goal and deadline are locked to protect backers.',
            ],
            [
                'title' => 'Contribute your way',
                'description' => 'Back a campaign with money through Stripe, or support it for free with a like or a social-media boost. Every contribution is recorded, and invalid ones are flagged if a campaign is suspended.',
            ],
            [
                'title' => 'Follow and get notified',
                'description' => 'Follow the campaigns you care about and receive a notification whenever the creator publishes an update or the campaign reaches a new status.',
            ],
            [
                'title' => 'Comment and discuss',
                'description' => 'Join the conversation on any campaign page and share feedback with creators and other backers.',
            ],
            [
                'title' => 'Track your activity',
                'description' => 'See the campaigns you have backed and the ones you follow from your personal dashboard, and manage your profile in one place.',
            ],
            [
                'title' => 'Safe and moderated',
                'description' => 'Administrators review campaigns, comments and reports, suspend abusive content and keep the platform fair for creators and backers.',
            ],
        ];
    }

    /**
     * US14 / R509 / UI04: public page with the frequently asked questions.
     */
    public function faq(): View
    {
        return view('pages.faq', [
            'faq' => $this->faqList(),
        ]);
    }

    /**
     * Questions and answers about using Dice & Pixel.
     *
     * @return list<array{question: string, answer: string}>
     */
    private function faqList(): array
    {
        return [
            [
                'question' => 'What is Dice & Pixel?',
                'answer' => 'Dice & Pixel is a crowdfunding platform for independent games. Creators publish a campaign with a funding goal and a deadline, and the community backs it with money or with non-monetary support such as likes and social-media boosts.',
            ],
            [
                'question' => 'How do I create a campaign?',
                'answer' => 'Sign in, open "Create Campaign" and describe your game, set a funding goal and a deadline, choose a category and pay the opening fee. The campaign becomes active as soon as the fee is confirmed.',
            ],
            [
                'question' => 'Can I change the goal or deadline later?',
                'answer' => 'You can edit them until the first contribution arrives or the campaign ends, whichever comes first. After that the goal and the deadline are locked, so backers can trust the conditions they supported.',
            ],
            [
                'question' => 'What happens if a campaign does not reach its goal?',
                'answer' => 'Campaigns close at the end of their selected last day in Lisbon, or at their original deadline for older campaigns. A campaign is successful when valid monetary contributions meet its goal at closing.',
            ],
            [
                'question' => 'Which payment methods are supported?',
                'answer' => 'Monetary contributions are processed through Stripe. Dice & Pixel never stores card details; only the transaction reference is kept so the contribution can be audited.',
            ],
            [
                'question' => 'Can I support a campaign without paying?',
                'answer' => 'Yes. You can give a like or social support for free, and you can follow a campaign to receive notifications whenever the creator publishes an update.',
            ],
            [
                'question' => 'What happens if a campaign is suspended?',
                'answer' => 'Administrators can suspend a campaign that breaks the rules. Its contributions stay visible for transparency but are marked as invalid and no longer count towards the goal.',
            ],
            [
                'question' => 'How do I report abusive content?',
                'answer' => 'Use the report action on a campaign, comment or user profile. The moderation team reviews every report and can remove content or suspend accounts.',
            ],
        ];
    }

    /**
     * US15 / R510 / UI05: public page with the contacts of the platform creators.
     */
    public function contacts(): View
    {
        return view('pages.contacts', [
            'creators' => $this->creators(),
        ]);
    }

    /**
     * The team behind Dice & Pixel, with the responsibilities each member
     * covered while building the prototype.
     *
     * @return list<array{name: string, role: string, area: string, email: string}>
     */
    private function creators(): array
    {
        return [
            [
                'name' => 'Gustavo Neto Pinho',
                'role' => 'Backend & data',
                'area' => 'Campaign search and filtering, contributions and profile management.',
                'email' => 'up202407098@up.pt',
            ],
            [
                'name' => 'Lucas Almeida e Silva Tavares',
                'role' => 'Frontend & static pages',
                'area' => 'Home, about, features, FAQ, contacts and the backer dashboard.',
                'email' => 'up202407709@up.pt',
            ],
            [
                'name' => 'Pedro Mestre Ribeiro',
                'role' => 'Authentication & moderation',
                'area' => 'Sign-in, sign-up, logout, campaign moderation and content review.',
                'email' => 'up202400103@up.pt',
            ],
            [
                'name' => 'Vasco Cabral Rodrigues Cunha Correia',
                'role' => 'Campaign management',
                'area' => 'Campaign creation and editing, updates, follows and comments.',
                'email' => 'up202405343@up.pt',
            ],
        ];
    }
}

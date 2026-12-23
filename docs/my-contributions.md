# Contributions

Dice & Pixel is a group project (LBAW 2026/27, group 2644). The work was split
by user story, so each member owned a set of stories end to end: database and
back-end logic, Blade views, and the feature tests.

## My user stories (Lucas Tavares)

### US06 - Use guided forms

- `app/Support/FormGuidance.php` turns validation failures into inline guidance
  messages, and `public/js/app.js` adds the client-side checks.
- `tests/Feature/US06GuidedFormsTest.php`.

### US11 to US15 - Public pages

- `HomeController` for the home page (US11) and `StaticPageController` for the
  about, main features, FAQ and contacts pages (US12 to US15).
- `tests/Feature/US11HomeTest.php` and `US12AboutTest.php` to `US15ContactsTest.php`.

### US27 and US28 - Backer history

- `ContributionController` for the contribution history (US27) and
  `FollowController` for the followed campaigns (US28).
- `tests/Feature/US27ContributionsTest.php` and `US28FollowingTest.php`.

### US37 and US38 - Creator and backer feeds

- `CommentController` for the comments on a creator's own campaigns (US37) and
  the updates feed for participating campaigns (US38).
- `tests/Feature/US37ViewCampaignCommentsTest.php` and
  `US38ViewParticipatingUpdatesTest.php`.

### US47 - Pay a contribution with Stripe

- `app/Services/StripeCheckoutService.php` creates the hosted Stripe Checkout
  session, `app/Support/StripeCheckoutSession.php` and
  `StripeCheckoutOutcome.php` model the session and its result, and
  `app/Http/Controllers/StripeWebhookController.php` handles the webhook.
- The return handler records the contribution only once, so replaying it does
  not duplicate the payment. When the campaign no longer accepts contributions,
  the app requests a full refund and remembers that decision for retries.
- `sql/us47_checkout_refunds.sql` adds the refund state to an existing database.
- `tests/Feature/US47StripePaymentTest.php` fakes Stripe and signs webhook
  payloads locally.

### US51 - Admin analytics dashboard charts

- `app/Support/PlatformAnalytics.php` computes the dashboard aggregates and
  `public/js/admin-analytics.js` renders them with Chart.js.
- `tests/Feature/US51AdminAnalyticsChartsTest.php`.

## Working with the group

Beyond the stories above, the group reviewed each other's pull requests and
integrated the modules. The database schema, the demo dataset and the release
image were built together. The user-story table in the README lists who owned
which story.

## What this repository adds

This personal copy republishes the group's product artefact with a fresh git
history, a GitHub Actions pipeline that runs the full test suite against a
PostgreSQL service, and the English documentation under `docs/`.

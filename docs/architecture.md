# Architecture

Dice & Pixel is a server-rendered Laravel application. There is no JavaScript
build step: Bootstrap, Bootstrap Icons, Chart.js and pusher-js are served from
`public/`, and the interactive behaviour is progressive enhancement on top of
ordinary forms.

## Request flow

1. **Routing** (`routes/web.php`) maps every page and action to a controller.
   Admin routes are grouped and protected by the `EnsureUserIsAdmin` middleware.
2. **Controllers** validate the request, authorise the action through a policy
   and delegate to models or services.
3. **Models** (Eloquent) hold the domain rules and relationships. **Policies**
   (`app/Policies/`) decide who may view or change a resource.
4. **Views** (`resources/views/`) render Blade templates. Layouts and reusable
   pieces live under `resources/views/components/`.

## Main building blocks

- **Controllers** (`app/Http/Controllers/`, 23 classes): authentication,
  campaigns, contributions, comments, follows, notifications, reports, profile,
  the admin area, the static pages and the Stripe webhook.
- **Models** (`app/Models/`, 13 classes): `User`, `Campaign`, `CampaignUpdate`,
  `Category`, `Comment`, `Contribution` (with `MonetaryContribution` and
  `NonMonetaryContribution`), `Follow`, `Media`, `Notification`, `Report` and
  `AccountAppeal`.
- **Services and support** (`app/Services/`, `app/Support/`):
  `StripeCheckoutService` for the hosted checkout, `PlatformAnalytics` for the
  dashboard aggregates, `NotificationDispatcher` for the in-app plus e-mail
  fan-out, `ScheduledCampaignEmails` for the scheduled digests and
  `FormGuidance` for the guided-form validation messages.
- **Events and mail** (`app/Events/`, `app/Mail/`): notifications are broadcast
  over a private Pusher channel and mirrored by e-mail.
- **Middleware** (`app/Http/Middleware/`): `EnsureUserIsAdmin` guards the admin
  area.

## Database

The SQL scripts under `sql/` are the single source of truth; the project does
not use Laravel migrations.

- `sql/a6_create.sql` defines the types, tables, indexes, triggers and functions
  that enforce the business rules (BR01 to BR10).
- `sql/demo_populate.sql` loads the demo users, campaigns, contributions,
  comments, follows and reports.
- `sql/us*.sql` are idempotent upgrade scripts for an existing database.

`database/seeders/DatabaseSeeder.php` runs these scripts against the schema
configured through `DB_SCHEMA`. PostgreSQL features carry part of the logic:
full-text search, triggers and functions, so the application and the database
enforce the same invariants.

## Real-time and scheduled work

- **Real-time notifications** use Laravel broadcasting with Pusher: the server
  dispatches an event and the browser subscribes to a private channel.
- **The scheduler** closes campaigns whose deadline has passed
  (`campaigns:close-due`) and queues owner closure messages and monthly
  summaries. Delivery state is tracked so retries are safe.

## Continuous integration

`.github/workflows/ci.yml` runs:

1. **Markdown lint** with `markdownlint-cli2`.
2. **Link check** with `lychee` (local and private links excluded).
3. **PHP tests** on `ubuntu-latest` with a PostgreSQL 16 service: `composer
   install`, a testing environment generated from `.env.testing.example`,
   `php artisan test` (414 feature tests) and `vendor/bin/pint --test`.

The test base class loads the SQL schema and the demo data once per process, so
the suite runs against a database built from the same scripts as production.

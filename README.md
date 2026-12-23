# Dice & Pixel

A crowdfunding platform for independent game creators, built with **Laravel 12**
and **PostgreSQL** for the **LBAW (Web Applications and Databases Lab)** course
at FEUP (group 2644).

[![CI](https://github.com/LucaMaguire81/Dice-and-Pixel/actions/workflows/ci.yml/badge.svg)](https://github.com/LucaMaguire81/Dice-and-Pixel/actions/workflows/ci.yml)

![Dice & Pixel](img/hero.png)

Creators publish campaigns for video games, board games, RPGs and other tabletop
projects. Backers can discover campaigns, contribute money or non-monetary
support, follow their favourite creators, and comment on updates. Administrators
moderate campaigns and review reports.

This repository is a personal, cleaned copy of the group's final A9 product
artefact, published as part of a portfolio. It has a fresh git history and runs
the full test suite in GitHub Actions.

- API specification: [`a7_openapi.yaml`](a7_openapi.yaml)
- Documentation: [`docs/`](docs/) (architecture, features, contributions, quality)
- Group artefacts: [revision history](docs/a9/revision-history.md),
  [usability](docs/a9/usability-checklist.md) and
  [accessibility](docs/a9/accessibility-checklist.md) checklists,
  [validation reports](docs/validation/README.md)

## Team

| Name | E-mail |
| --- | --- |
| Gustavo Neto Pinho | up202407098@up.pt |
| Lucas Almeida e Silva Tavares | up202407709@up.pt |
| Pedro Mestre Ribeiro | up202400103@up.pt |
| Vasco Cabral Rodrigues Cunha Correia | up202405343@up.pt |

## My role

I am **Lucas Tavares**. Within the group I owned the following user stories,
from the database and back-end logic to the Blade views and the feature tests:

- **US06 Use Guided Forms** : client, server and database validation with inline guidance.
- **US11 See Home**, **US12 See About**, **US13 Consult Main Features**,
  **US14 Consult FAQ**, **US15 Consult Contacts** : the public static pages and
  the home page discovery blocks.
- **US27 View My Contributions** and **US28 View Followed Campaigns** : the
  backer's contribution history and the list of followed campaigns.
- **US37 View Comments on Own Campaigns** and **US38 View Participating Campaign
  Updates** : creator-side comment review and the updates feed for backers.
- **US47 Pay Contribution with Stripe** : the Stripe Checkout integration, the
  idempotent return handler and the refund path when a campaign no longer
  accepts contributions.
- **US51 Admin Analytics Dashboard Charts** : the administration dashboard
  charts (Chart.js) fed by the platform analytics service.

The user-story table below lists the whole group's responsibilities. See
[docs/my-contributions.md](docs/my-contributions.md) for the details.

## Screenshots

![Dice & Pixel screens](img/gallery.png)

## Stack

| Library / package | Version | Used for |
| --- | --- | --- |
| PHP | 8.3 | Application runtime (PHP-FPM in the image) |
| Laravel | 12 | MVC framework: routing, controllers, Eloquent, policies, validation, Blade |
| PostgreSQL | 16 | Database, full-text search, triggers and functions (BR01 to BR10) |
| Bootstrap | 5.3.3 | Responsive UI and components (served from `public/`, no build step) |
| Bootstrap Icons | 1.11.3 | Icon set |
| pusher/pusher-php-server | 7.3 | Server-side broadcast of notifications |
| pusher-js | 8.x | Browser client for the private notification channel |
| laravel/socialite | 5.33 | Google OAuth sign-up and sign-in (US03, US04) |
| stripe/stripe-php | 17 | Hosted Stripe Checkout for monetary contributions (US47) |
| chart.js | 4.4 | Locally served charts on the administration analytics dashboard (US51) |
| PHPUnit | 11 | Automated feature tests (one file per user story) |
| Laravel Pint | 1.x | Code style (PSR-12) |
| Faker | 1.x | Test data generation |
| Nginx | stable | Web server in the production image |
| Docker / Docker Compose | n/a | Production image and local PostgreSQL/pgAdmin services |

## Requirements

- PHP 8.3 with the `pdo_pgsql` extension
- Composer 2
- Docker (for the local PostgreSQL server)
- `psql` client (optional, for inspecting the database)

## Local setup

```bash
# 1. Install PHP dependencies
composer install

# 2. Create the local environment file and application key
cp .env.example .env
php artisan key:generate

# 3. Start PostgreSQL and pgAdmin
docker compose up -d

# 4. Recreate the Dice & Pixel schema and load the demo dataset
php artisan db:seed

# 5. Link uploaded media (profile photos and campaign media)
php artisan storage:link

# 6. Run the application
php artisan serve
```

The application is available at <http://localhost:8000>. pgAdmin is available at
<http://localhost:4321> (login: `lbaw@example.org` / `password`).

### Database seeding

`php artisan db:seed` is **destructive**: it drops and recreates the schema named
by `DB_SCHEMA` (`lbaw2644` by default). It then runs the project's canonical SQL
scripts:

1. [`sql/a6_create.sql`](sql/a6_create.sql): types, tables, indexes, triggers and functions
2. [`sql/us47_checkout_refunds.sql`](sql/us47_checkout_refunds.sql): refund decisions for Stripe Checkout
3. [`sql/demo_populate.sql`](sql/demo_populate.sql): demo users, campaigns, contributions, comments, follows and reports

Older installations that predate the `users.remember_token` column can add it
with [`sql/us01_remember_token.sql`](sql/us01_remember_token.sql), which is
idempotent and only needed when the column is missing (sign-in with a remembered
session and Google sign-in fail without it).

The SQL files are the single source of truth for the database; the application
does not use Laravel migrations.

For existing databases, apply `sql/audit_campaign_closure.sql` once to the configured
schema before running the new scheduler. It preserves existing data and deadlines.
The scheduler invokes `campaigns:close-due` every minute, including midnight in Lisbon,
and catches up on missed runs. The Docker entrypoint starts the Laravel scheduler.
Outside Docker, run `php artisan schedule:run` each minute through cron.
The official platform campaign is excluded from automatic closing.

Apply `sql/audit_campaign_emails.sql` after the closure upgrade. The scheduler
queues owner closure messages and monthly summaries for opted-in active followers.
Monthly summaries cover the previous Lisbon calendar month and are queued at 09:00
on the first day, with catch-up on days 2 and 3. They include updates and valid support
since the current follow began. Results belong to the last support day in Lisbon,
even if the scheduler runs late. Recipients can change the preference on
Followed campaigns. The email delivery table tracks claims, retries and terminal
outcomes. Failed SMTP deliveries get up to five attempts in total. Inspect rows with
`failed_at` set and reconcile delivery with SMTP logs before retrying them manually.
If SMTP accepted a message before the process crashed, an automatic retry may
deliver it again. The delivery state cannot guarantee exactly-once SMTP delivery.

For a smaller A6-only sample dataset, run `sql/a6_populate.sql` manually instead:

```bash
docker exec -i -e PGOPTIONS='-c search_path=lbaw2644,public' \
  "$(docker compose ps -q postgres)" psql -U postgres -d postgres -v ON_ERROR_STOP=1 \
  < sql/a6_populate.sql
```

### Demo accounts

All password-based demo accounts use the password **`password123`**:

| Role | Email |
| --- | --- |
| Administrator | `admin@diceandpixel.pt` |
| Creator | `creator1@diceandpixel.pt` |
| Creator | `creator2@diceandpixel.pt` |
| Backer | `backer@diceandpixel.pt` |
| Suspended account (appeal flow) | `suspended@diceandpixel.pt` |

### Email delivery in the image (US48)

The production image carries the SMTP account from `.env.production` at build
time and also reads the `MAIL_*` variables from the container environment at
start-up, so a different account can be supplied without rebuilding:

```bash
docker run -d --name lbaw2644 -p 8001:80 \
  -e MAIL_HOST=sandbox.smtp.mailtrap.io -e MAIL_PORT=2525 \
  -e MAIL_USERNAME='<smtp user>' -e MAIL_PASSWORD='<smtp password>' \
  gitlab.up.pt:5050/lbaw/lbaw2627/lbaw2644:latest
```

The variables, the development setup and the `log` fallback are described under
[E-mail notifications (US48)](#e-mail-notifications-us48).

### Google OAuth sign-up and sign-in (US03, US04)

Google sign-up and sign-in need an OAuth client, so they are optional for local development:
without credentials the buttons on the registration and login pages answer with a friendly
message instead of failing. To enable them:

1. In the Google Cloud console, create a project and open **Google Auth Platform**.
2. Set an app name and support e-mail, choose the **External** audience and add the accounts
   that will test the flow as test users.
3. Create an OAuth client of type **Web application** and register these authorized redirect
   URIs, without a trailing slash: `http://localhost:8000/auth/google/callback` for
   `php artisan serve` and `http://localhost:8001/auth/google/callback` for the container.
4. Copy the client ID and secret into `.env`:

```dotenv
GOOGLE_CLIENT_ID=...apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

Only the non-sensitive `openid`, `email` and `profile` scopes are requested, so the app needs
no Google verification. The test suite mocks the Google driver and never contacts Google.

### Payments (Stripe)

Monetary contributions are paid through **Stripe Checkout** (US47): the browser is redirected to a
page hosted by Stripe, so card data never reaches the application. The keys live only in the
git-ignored `.env`:

```bash
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
STRIPE_CURRENCY=eur
```

- Test card: `4242 4242 4242 4242`, any future expiry date and any CVC.
- The return URL (`GET /campaigns/{id}/contributions/complete`) re-reads the session from Stripe and
  records the contribution only once; replaying it does not duplicate the payment.
- `POST /stripe/webhook` is the safety net for users who close the browser before returning. The
  payload is verified against `STRIPE_WEBHOOK_SECRET` and the route is exempt from CSRF. Locally,
  forward events with `stripe listen --forward-to localhost:8000/stripe/webhook`.
- Both confirmation paths check eligibility when the payment is first processed. If the campaign
  no longer accepts contributions (including if it was deleted), the app requests a full refund
  and keeps that decision for retries. A contribution recorded before suspension remains in the
  backer's history under the existing invalidation rule.
- Before enabling Stripe on an existing database, apply
  [`sql/us47_checkout_refunds.sql`](sql/us47_checkout_refunds.sql) with the app's schema on the
  PostgreSQL search path. The script preserves existing data and can be run again safely.
- Automated tests fake Stripe calls and sign webhook payloads locally.

### E-mail notifications (US48)

Every in-app notification (new contribution, new comment, campaign status change, campaign update)
is mirrored by e-mail, and the password recovery link is delivered the same way. The transport is
configured with the standard Laravel variables in the git-ignored `.env`:

```bash
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io   # or a real SMTP server
MAIL_PORT=2525
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=hello@diceandpixel.pt
MAIL_FROM_NAME="Dice & Pixel"
```

Without `MAIL_MAILER` the application falls back to the `log` driver
(`config/mail.php`) and the messages are written to `storage/logs/laravel.log`, which is enough to
inspect the content locally but does not deliver anything. A failing mail transport never breaks the
action that triggered the notification: the in-app row is already stored and the exception is
swallowed in `App\Support\NotificationDispatcher`.

### Official platform support (US49)

The campaign at `/support-platform` uses Stripe Checkout for donations. Confirmed payments count
toward global and personal milestones. Public leaderboard totals and profile badges use only
public donations.

For an existing database, apply [`sql/us49_platform_support.sql`](sql/us49_platform_support.sql)
with the app schema on the PostgreSQL search path before deploying. It adds the fields and
creates one official campaign, using the active administrator and category with the lowest IDs.
The script preserves existing data and can be run again. Fresh demo installs already include the
campaign.

### Optional campaign covers (US52)

Creators can upload an optional cover when creating or editing a campaign. The public campaign
page and discovery cards show the selected cover. The card placeholder is used until a cover
is uploaded.

For an existing database, apply [`sql/us52_campaign_cover.sql`](sql/us52_campaign_cover.sql) with
the app schema on the PostgreSQL search path. The script adds a nullable column and preserves
existing rows.

## Tests

The test suite uses its own database, `lbaw2644_test`. Create it once and set up the
local (git-ignored) test environment file:

```bash
docker compose exec postgres psql -U postgres -c "CREATE DATABASE lbaw2644_test"
cp .env.testing.example .env.testing
php artisan key:generate --env=testing --show   # paste the key into .env.testing
# set DB_USERNAME / DB_PASSWORD in .env.testing if they differ from the defaults
```

Then run:

```bash
php artisan test
```

The base test case loads the same SQL scripts as the seeder once per test process.
Each feature test then wraps its changes in a transaction. There is one test file
per user story (`tests/Feature/USxx*.php`), plus `ErrorPagesTest` for the 403, 404,
419 and 500 pages, `RouteVerbTest` for the HTTP verbs of the action routes and
`AdminUserAccountsTest` for the user administration screens. The suite currently
runs **414 tests**.

## Production image

The final product is published in the group's GitLab Container Registry as
`gitlab.up.pt:5050/lbaw/lbaw2627/lbaw2644:latest`. The image is pre-configured to
use the production PostgreSQL database at `db.fe.up.pt` (schema `lbaw2644`), so it
can be started with a single command:

```bash
docker run -d --name lbaw2644 -p 8001:80 \
  gitlab.up.pt:5050/lbaw/lbaw2627/lbaw2644:latest
```

The application is then available at <http://localhost:8001>; the administration
area is at <http://localhost:8001/admin>. The demo credentials for each role are
listed in [Demo accounts](#demo-accounts).

To run the image against a different database, override the connection settings
without rebuilding it:

```bash
docker run -d --name lbaw2644 -p 8001:80 \
  -e DB_HOST=db.fe.up.pt -e DB_DATABASE=lbaw2644 -e DB_SCHEMA=lbaw2644 \
  -e DB_USERNAME=lbaw2644 -e DB_PASSWORD='<database password>' \
  gitlab.up.pt:5050/lbaw/lbaw2627/lbaw2644:latest
```

The container runs PHP-FPM and Nginx and rebuilds the Laravel caches on start-up,
so configuration changes only take effect after `docker restart lbaw2644`.

### Building the image

The image is defined by [`Dockerfile`](Dockerfile) and uses `.env.production`,
which the Dockerfile copies into the image. The file is git-ignored, so a fresh
clone has to create it before building. Copy the example and fill in the real
credentials:

```bash
cp .env.production.example .env.production
# edit APP_KEY, DB_PASSWORD and the service credentials, then:
docker build -t lbaw2644 .
```

The image needs the following variables to expose every feature; the ones that
are missing fall back to a safe default and disable the matching feature:

| Variable | Feature that stops working without it |
| --- | --- |
| `APP_KEY` | Sessions, CSRF tokens and encrypted cookies |
| `DB_*` | Every page (the connection to `db.fe.up.pt`) |
| `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` | Monetary contributions (US47) |
| `MAIL_MAILER` and the `MAIL_*` server settings | Notification e-mails and password recovery (US48) |
| `PUSHER_APP_*` with `BROADCAST_CONNECTION=pusher` | Real-time notification delivery (US45) |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Google sign-in and sign-up (US03, US04) |

To build and push the multi-architecture image to the GitLab Container Registry:

```bash
docker login gitlab.up.pt:5050
./upload_image.sh
```

## Project layout

```text
app/                  Controllers, models, policies, services and middleware
config/               Laravel configuration
database/seeders/     DatabaseSeeder (runs the SQL scripts below)
resources/views/      Blade templates (layouts, auth, pages, admin)
routes/web.php        Web routes
sql/a6_create.sql     A6 schema, indexes, triggers and functions
sql/a6_populate.sql   Minimal A6 sample data
sql/demo_populate.sql Rich demo and test data
tests/Feature/        Feature tests organised by user story
```

## Implemented modules

- **M01 (Authentication and profile):** registration, login, logout, password recovery, account
  appeal, guided forms, profile view/edit, account deletion with anonymisation
- **M02 (Campaign discovery):** catalogue, search (with prefix full-text search), filter, sort,
  recent/popular campaigns, campaign details
- **M03 (Campaign management):** create, edit, delete/archive, media gallery, post updates,
  my campaigns, backers, contributions received
- **M04 (Community):** monetary contributions paid through Stripe Checkout, non-monetary
  contributions (including anonymous mode, visibility toggle and like/support toggle), reports,
  follows, comments, contribution history, followed campaigns, participating updates, notifications
  with real-time delivery and mark-as-read
- **M05 (Administration):** campaign moderation, report review, category management, user account
  management, an analytics dashboard with charts, static pages (about, features, FAQ, contacts)

## User stories

All [prototype] and [product] user stories are implemented, as well as the [innovation] stories
US03 (Google OAuth sign-up), US04 (Google OAuth sign-in), US23 (anonymous contributions), US39
(collaborative campaigns), US47 (Stripe Checkout), US49 (platform support donations), US50 (opening
fee), US51 (admin analytics charts) and US52 (optional campaign cover).
The table lists every user story, its module, priority, responsible team member and completion state.

| US | Name | Module | Priority | Responsible | State |
| --- | --- | --- | --- | --- | --- |
| US01 | Sign-in | M01 | Prototype | Pedro Ribeiro | 100% |
| US02 | Sign-up | M01 | Prototype | Pedro Ribeiro | 100% |
| US03 | Google OAuth API Sign-up | M01 | Innovation | Pedro Ribeiro | 100% |
| US04 | Google OAuth API Sign-in | M01 | Innovation | Pedro Ribeiro | 100% |
| US05 | Recover Password | M01 | Product | Pedro Ribeiro | 100% |
| US06 | Use Guided Forms | M01 | Product | Lucas Tavares | 100% |
| US07 | Appeal Account Suspension | M01 | Product | Pedro Ribeiro | 100% |
| US11 | See Home | M02 | Prototype | Lucas Tavares | 100% |
| US12 | See About | M05 | Prototype | Lucas Tavares | 100% |
| US13 | Consult Main Features | M05 | Prototype | Lucas Tavares | 100% |
| US14 | Consult FAQ | M05 | Prototype | Lucas Tavares | 100% |
| US15 | Consult Contacts | M05 | Prototype | Lucas Tavares | 100% |
| US16 | Browse Campaigns | M02 | Prototype | Pedro Ribeiro | 100% |
| US17 | View Campaign Details | M02 | Prototype | Pedro Ribeiro | 100% |
| US18 | Search Campaigns | M02 | Prototype | Gustavo Pinho | 100% |
| US19 | Filter and Sort Campaigns | M02 | Prototype | Gustavo Pinho | 100% |
| US20 | View Recent or Popular Campaigns | M02 | Product | Pedro Ribeiro | 100% |
| US21 | Create Campaign | M03 | Prototype | Vasco Correia | 100% |
| US22 | Contribute to Campaign | M04 | Prototype | Gustavo Pinho | 100% |
| US23 | Contribute Anonymously | M04 | Innovation | Gustavo Pinho | 100% |
| US24 | Follow or Unfollow Campaign | M04 | Prototype | Pedro Ribeiro | 100% |
| US25 | Comment on Campaign | M04 | Prototype | Pedro Ribeiro | 100% |
| US26 | Report Campaign | M04 | Product | Vasco Correia | 100% |
| US27 | View My Contributions | M04 | Prototype | Lucas Tavares | 100% |
| US28 | View Followed Campaigns | M04 | Prototype | Lucas Tavares | 100% |
| US29 | View and Edit Profile | M01 | Prototype | Gustavo Pinho | 100% |
| US30 | Delete Account | M01 | Product | Gustavo Pinho | 100% |
| US31 | View Campaign Backers | M03 | Product | Vasco Correia | 100% |
| US32 | Edit Campaign | M03 | Prototype | Vasco Correia | 100% |
| US33 | Delete Campaign | M03 | Prototype | Vasco Correia | 100% |
| US34 | Post Campaign Update | M03 | Prototype | Vasco Correia | 100% |
| US35 | Manage Campaign Media | M03 | Product | Gustavo Pinho | 100% |
| US36 | View Contributions to Own Campaigns | M03 | Product | Gustavo Pinho | 100% |
| US37 | View Comments on Own Campaigns | M04 | Product | Lucas Tavares | 100% |
| US38 | View Participating Campaign Updates | M04 | Product | Lucas Tavares | 100% |
| US39 | Support Collaborative Campaigns | M03 | Innovation | Vasco Correia | 100% |
| US40 | Logout | M01 | Prototype | Pedro Ribeiro | 100% |
| US41 | Moderate Campaigns | M05 | Prototype | Pedro Ribeiro | 100% |
| US42 | Review Inappropriate Content | M05 | Prototype | Pedro Ribeiro | 100% |
| US43 | Manage Campaign Categories | M05 | Product | Pedro Ribeiro | 100% |
| US44 | Manage Users | M05 | Product | Pedro Ribeiro | 100% |
| US45 | View Notifications | M04 | Product | Vasco Correia | 100% |
| US46 | Mark Notification as Read | M04 | Product | Vasco Correia | 100% |
| US47 | Pay Contribution with Stripe | M04 | Innovation | Lucas Tavares | 100% |
| US48 | Email Notifications & Real Email Password Recovery | M01 / M04 | Innovation | Pedro Ribeiro | 100% |
| US49 | Platform Support Donations (Official Site Campaign) | M04 | Innovation | Gustavo Pinho | 100% |
| US50 | Campaign Opening Fee Payment & Management | M03 / M05 | Innovation | Vasco Correia | 100% |
| US51 | Admin Analytics Dashboard Charts | M05 | Innovation | Lucas Tavares | 100% |
| US52 | Set an Optional Campaign Cover Image | M03 | Innovation | Vasco Correia | 100% |

## Accessibility and error handling

- Bootstrap components with `aria-*` attributes, visible focus styles, a skip link, and `role="alert"`
  validation messages (see `resources/views/components/form/`).
- Custom error pages for 403, 404, 419 and 500 (`resources/views/errors/`).
- Validation is enforced on the client (`public/js/app.js`), on the server
  (`app/Support/FormGuidance.php`) and in the database (triggers and checks in
  `sql/a6_create.sql`).
- Reports from the W3C HTML and CSS validators are kept in
  [`docs/validation/`](docs/validation/README.md); the usability and accessibility
  reviews are in [`docs/a9/`](docs/a9/).

## Attribution

Dice & Pixel was built by group **2644** for the LBAW course at FEUP in
2026/2027. This repository republishes the group's product artefact with a
fresh git history; the code, the SQL scripts and the documentation are the
group's work.

The application bundles third-party libraries served locally:
[Bootstrap](https://getbootstrap.com/) and
[Bootstrap Icons](https://icons.getbootstrap.com/) (MIT),
[Chart.js](https://www.chartjs.org/) (MIT) and
[pusher-js](https://github.com/pusher/pusher-js) (MIT). The demo campaign media
under `storage/app/public/demo/` is sample content for the demo dataset.

## License

Released under the MIT License. See [LICENSE](LICENSE).

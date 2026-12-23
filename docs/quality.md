# Quality

This document describes the checks that run on every change and the quality work
carried out during the project.

## Continuous integration

`.github/workflows/ci.yml` runs three jobs:

| Job | Tool | Scope |
| --- | --- | --- |
| Markdown lint | `markdownlint-cli2` | All Markdown files |
| Link check | `lychee` | All Markdown files, with local and private links excluded |
| PHP tests | PHPUnit + Pint | The Laravel application, against PostgreSQL 16 |

The PHP job starts a PostgreSQL 16 service, installs the dependencies, builds a
testing environment from `.env.testing.example`, runs `php artisan test` (414
feature tests) and checks the code style with `vendor/bin/pint --test`.

## Tests

There is one feature test per user story (`tests/Feature/USxx*.php`), plus
`ErrorPagesTest` for the 403, 404, 419 and 500 pages, `RouteVerbTest` for the
HTTP verbs of the action routes and `AdminUserAccountsTest` for the user
administration screens.

The base test case loads `sql/a6_create.sql`, `sql/us47_checkout_refunds.sql`
and `sql/demo_populate.sql` once per process and refuses to run unless the
database name ends in `_test`, so the suite can never touch a development
database. Each test then wraps its changes in a transaction.

## Validation and accessibility

- W3C HTML and CSS validation reports are kept in `docs/validation/`: zero errors
  on the validated pages and stylesheet.
- The usability and accessibility checklists are in `docs/a9/`.
- The interface uses Bootstrap components with `aria-*` attributes, visible
  focus styles, a skip link and `role="alert"` validation messages.

## Repository hygiene

- No secrets are committed: the Stripe, Google, SMTP, Pusher and database
  credentials live only in the git-ignored `.env`, `.env.testing` and
  `.env.production` files, and the committed examples use empty or placeholder
  values.
- No build artefacts or dependencies are committed (`vendor/`, `node_modules/`,
  `public/build`, logs and caches are ignored).
- The personal repository has a clean history and does not include the group
  repository's history.

## Known limitations

- The Stripe Checkout flow needs real test keys to run end to end; the automated
  tests fake the Stripe calls.
- Real-time notifications need a Pusher account; without it the application
  falls back to the in-app notification only.
- The application depends on a PostgreSQL server, so it cannot be exercised
  without a database.

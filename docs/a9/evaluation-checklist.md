# A9 evaluation checklist: where to find the evidence

**Product:** Dice & Pixel, LBAW 2026/27, group 2644
**Artefact:** A9, Product
**Repository:** <https://gitlab.up.pt/lbaw/lbaw2627/lbaw2644>

This page maps every item of the A9 evaluation grid to the place where the
evidence lives, so the evaluation does not depend on searching the repository.

## Artefact

| # | Item | Evidence |
| --- | --- | --- |
| 1.1 | Reference and name are clear | `README.md` title, subtitle and the sentence "This repository is the **A9 product artefact**" |
| 1.2 | Goal presented in 1-2 sentences | Second paragraph of `README.md` |

## Product information

| # | Item | Evidence |
| --- | --- | --- |
| 2.1 | Brief product presentation | `README.md` (introduction, "Implemented modules", `docs/a9/README.md`) |
| 2.2 | List of all user stories | `README.md` → "User stories" (US01-US52, implemented or not) |
| 2.3 | Team member per story | `README.md` → column "Responsible" |
| 2.4 | Completion state per story | `README.md` → column "State" |
| 2.5 | Revision history of A2 and A7 | [`revision-history.md`](revision-history.md) |
| 2.6 | Link to the final release | `README.md` → "Final release (tag `PA`)" |
| 2.7 | Docker command for the registry image | `README.md` → "Production image" |
| 2.8 | Credentials per role | `README.md` → "Demo accounts" (administrator, two creators, backer, suspended) |
| 2.9 | README updated | `README.md` → "Production image" and "Demo accounts" |

## Features

| # | Item | Evidence |
| --- | --- | --- |
| 3.1 | Contextual help | `resources/views/components/form/field.blade.php`, `app/Support/FormGuidance.php`, US06 |
| 3.2 | About page | `GET /about` (US12) |
| 3.3 | Client-side validation | HTML constraints in the Blade forms + `initGuidedForms()` in `public/js/app.js` |
| 3.4 | Server-side validation | `$request->validate()` in the controllers with `FormGuidance` messages |
| 3.5 | Prototype and product stories | `README.md` table, all at 100% |
| 3.6 | Innovation stories | `README.md` table: US03, US04, US23, US39, US47, US48, US49, US50, US51, US52 |
| 3.7 | Authentication | `Auth\LoginController`, `LoginController@logout` (US01, US40) |
| 3.8 | Registration | `Auth\RegisterController` (US02) |
| 3.9 | Account deletion | `ProfileController@destroy` with anonymisation (US30) |
| 3.10 | Password recovery | `Auth\ForgotPasswordController`, `Auth\ResetPasswordController` (US05) |
| 3.11 | Access control | `app/Policies/*`, `Gate::authorize()` in the controllers, `admin` middleware |
| 3.12 | Administration | `AdminController`, `AdminUserController`, `AdminCategoryController`, `AdminReportController`, `AdminAppealController` |
| 3.13 | Full-text search | `campaign.tsvectors` with a GIN index in `sql/a6_create.sql` (US18) |
| 3.14 | Weighted full-text search | `setweight(title, 'A')` and `setweight(description, 'B')` in the campaign trigger |
| 3.15 | Advanced search with filters | `CampaignSearchController@index` (category, status, deadline, goal, creator, sort) (US19) |
| 3.16 | AJAX interactions | `public/js/app.js`: support toggle, follow, comment, notifications, contribution filters |
| 3.17 | Feedback messages | `withSuccess`/`withErrors`, `layouts/app.blade.php` flash area, notification e-mails (US48) |

## Architecture and technologies

| # | Item | Evidence |
| --- | --- | --- |
| 4.1 | Template code removed | No `Thingy`, `Card`, `Item` or `/cards` code remains |
| 4.2 | Additional libraries listed | `README.md` → "Stack" |
| 4.3 | No unauthorised libraries | Bootstrap, Bootstrap Icons, Chart.js, pusher-js served from `public/`; no jQuery, no CDN, no build step |
| 4.4 | Complex code commented | SQL triggers and functions, `StripeCheckoutService`, `PlatformAnalytics`, `NotificationDispatcher` |
| 4.5 | Feedback messages | Same evidence as 3.17 |
| 4.6 | No temporary files | `git ls-files` contains no logs, backups or scratch files |
| 4.7 | No hotlinked resources | Every asset is served from `public/`; no external `src`/`href` in the views |
| 4.8 | Routes | `routes/web.php`, `RouteVerbTest` for the HTTP verbs |
| 4.9 | Controllers | `app/Http/Controllers/`, one controller per resource |
| 4.10 | Templates | `resources/views/` with `layouts/`, `pages/`, `partials/`, `components/` |
| 4.11 | Data access | Eloquent models and scopes (`Campaign::scopeSearch`, `scopeParticipatedBy`, …) |
| 4.12 | Policies | `app/Policies/*`, registered by convention and exercised by the feature tests |
| 4.13 | HTML validation report | [`../validation/html-validation.pdf`](../validation/html-validation.pdf) |
| 4.14 | CSS validation report | [`../validation/css-validation.pdf`](../validation/css-validation.pdf) |
| 4.15 | Semantic HTML | Landmarks, one `h1` per page, `<th>` in tables, `<article>` for cards |
| 4.16 | Minimal CSS redundancy | One stylesheet layered on Bootstrap: brand variables plus a small set of component rules |
| 4.17 | No URL manipulation | Route model binding, policies and the 403/404/419/500 pages (`ErrorPagesTest`) |
| 4.18 | No input manipulation | Server-side validation, CSRF tokens, escaped Blade output (no `{!! !!}` with user data) |
| 4.19 | Internal errors handled | `resources/views/errors/*`, `ErrorPagesTest` (the 500 page never shows a stack trace) |
| 4.20 | `APP_DEBUG` set to `TRUE` | `.env.production.example` ships `APP_DEBUG=true` for the evaluation of the deployed image |

## Usability and accessibility

| # | Item | Evidence |
| --- | --- | --- |
| 5.1 | Usability checklist | [`usability-checklist.md`](usability-checklist.md) |
| 5.2 | Accessibility checklist | [`accessibility-checklist.md`](accessibility-checklist.md) |
| 5.3 | Responsive design | Bootstrap grid and utilities; reflow checked at 320-375 px in the accessibility checklist |

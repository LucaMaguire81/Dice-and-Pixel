# Usability checklist (A9, item 5.1)

**Product:** Dice & Pixel, LBAW 2026/27, group 2644
**Review date:** 2026-12-16
**Scope:** the whole product on `main` (`0030131`), reviewed locally with the
demo dataset (`php artisan db:seed`) in the demo accounts for backer, creator
and administrator.
**Method:** heuristic evaluation against Nielsen's ten usability heuristics,
supported by the automated feature suite (414 tests) and a manual pass over the
main flows at 375 px, 768 px and 1366 px wide.

Status: ✅ passes · ⚠️ passes with a caveat · ❌ fails (fix planned).

## Nielsen's ten heuristics

| # | Heuristic | Status | Evidence |
| --- | --- | --- | --- |
| 1 | Visibility of system status | ✅ | Flash messages for every redirect (`withSuccess`/`withErrors`, 87 call sites), progress bars on campaigns with `aria-valuenow`, loading labels on AJAX buttons, unread badge on notifications, and the checkout result banner (paid/cancelled) on the campaign page. |
| 2 | Match between system and the real world | ✅ | Interface in English (C02), amounts in EUR with `number_format`, dates in a readable format, campaign vocabulary (goal, backers, funded, updates) used consistently. |
| 3 | User control and freedom | ✅ | Every form has a cancel/back link; like/social support and follow are toggles; destructive actions (delete campaign, delete account, delete media, moderate) go through a confirmation modal; AJAX actions can be retried. |
| 4 | Consistency and standards | ✅ | One Bootstrap 5 component library, one navbar/footer, consistent button hierarchy (`btn-dp-primary`, `btn-outline-dp`), RESTful URLs, pagination in Bootstrap mode. |
| 5 | Error prevention | ✅ | `required`, `type`, `min`/`max`, `maxlength` and `pattern` in HTML; inline JS validation on `blur`/`input`; server validation with contextual messages; disabled states prevent repeated submissions; uniqueness checks for e-mail and transactions. |
| 6 | Recognition rather than recall | ✅ | Every field has a visible label, placeholder, contextual help (`x-form.field`) and an error summary (`x-form.summary`); navigation exposes Home, Campaigns, Notifications, My contributions, My campaigns and the administration area according to role. |
| 7 | Flexibility and efficiency of use | ✅ | Full-text search, filters, sorting and pagination on `/campaigns`; AJAX filters on the creator contribution feed, backers and notifications; direct links from the profile and campaign pages to the creator feeds. |
| 8 | Aesthetic and minimalist design | ✅ | Consistent cards and spacing, one accent palette, decorative icons hidden from assistive technology (`aria-hidden`), empty states instead of blank tables. |
| 9 | Help users recognise, diagnose and recover from errors | ✅ | Inline field errors next to the input, an error summary at the top of the form, friendly 403/404/419/500 pages, and specific messages for suspended accounts, closed campaigns and unavailable Stripe sessions. |
| 10 | Help and documentation | ✅ | About, Features, FAQ and Contacts pages (US12-US15) plus contextual help in every guided form (US06). |

## Task-based checks

| Task | Result |
| --- | --- |
| Register, sign in and sign out | ✅ Sign-up validates e-mail uniqueness and password rules; sign-in reports invalid credentials inline; logout is a POST. |
| Recover a password | ✅ The request always answers with the same neutral message; the reset link is single-use and time limited. |
| Browse, search, filter and sort campaigns | ✅ Search accepts partial words, filters combine with sorting and the result count updates. |
| Open a campaign and contribute | ✅ Monetary contributions redirect to Stripe Checkout; non-monetary support and follows are toggles with immediate feedback. |
| Create, edit, archive and delete a campaign | ✅ Editing a campaign with contributions hides the locked fields and explains why; deleting a campaign with contributions archives it. |
| Moderate campaigns and review reports | ✅ Status changes require a reason when suspending; the confirmation modal names the target. |
| Manage users and categories | ✅ Search and filters work; guards prevent self-suspension and removing the last administrator. |
| Read notifications | ✅ The bell badge shows the unread count, the list marks unread items, and every in-app notification is mirrored by e-mail (US48) so the user is not forced to poll the page. |
| Read the administration analytics | ✅ Five charts summarise campaigns by status, top categories, monthly contributions and monthly registrations; each chart has a data table behind a `<summary>` toggle for exact values. |
| Use the product at 375 px wide | ✅ Navbar collapses, cards stack, tables scroll horizontally inside `.table-responsive`, forms use full width. |

## Issues found and fixed in this review

- **Low contrast on the dark accent and muted copy** (`public/css/app.css`):
  white text on `--dp-accent-dark` was 3.36:1 and muted text on the soft brand
  background was 3.93:1. Both values were darkened (now 5.32:1 and 5.11:1
  respectively).
- **No way to jump over the navigation with the keyboard:** a
  "Skip to main content" link was added at the top of `layouts/app.blade.php`.

## Known limitations

- The interface is English-only by project requirement (C02); no localisation.
- The Nu Html Checker still reports informational messages about
  `aria-disabled` on Bootstrap pagination `<li>` elements and about cards without
  a heading. They do not block any task and come from the framework markup.
- No formal usability test with external users was run; the checklist is a
  heuristic evaluation supported by the automated suite.

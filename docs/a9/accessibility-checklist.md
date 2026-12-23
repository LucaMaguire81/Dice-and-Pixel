# Accessibility checklist (A9, item 5.2)

**Product:** Dice & Pixel, LBAW 2026/27, group 2644
**Review date:** 2026-12-16
**Scope:** the whole product on `main` (`0030131`), with the demo dataset and the
automated feature suite (414 tests).
**Standard:** WCAG 2.2 level AA, checked with a manual review of the Blade
templates and stylesheet, the Nu Html Checker report (0 errors, see
[`html-validation.pdf`](../validation/html-validation.pdf)) and computed contrast
ratios for the brand palette.

Status: ✅ implemented · ⚠️ implemented with a caveat · ❌ not implemented.

## Perceivable

| Criterion | Status | Evidence |
| --- | --- | --- |
| 1.1.1 Non-text content | ✅ | All seven `<img>` elements (profile photos, campaign covers, media cards) have a meaningful `alt`; icons are decorative (`aria-hidden="true"`) and never carry the only copy of an action. The analytics charts expose their series through `role="img"` with an `aria-label` and an equivalent data table. |
| 1.3.1 Info and relationships | ✅ | Landmarks (`nav`, `main`, `footer`), one `h1` per page, `label`/`for` pairs, `aria-describedby` on guided fields, `<th>` in every table, definition lists for campaign metadata. |
| 1.3.2 Meaningful sequence | ✅ | DOM order matches the visual order; the page header precedes the content and the footer follows it. |
| 1.3.3 Sensory characteristics | ✅ | Instructions name the field or control ("Use the e-mail address you registered with") instead of relying on position or colour. |
| 1.3.4 Orientation | ✅ | No orientation lock; the layout works in portrait and landscape. |
| 1.3.5 Identify input purpose | ⚠️ | E-mail, password and name fields use suitable `type`/`autocomplete` values; address or payment data are never collected by the application (Stripe hosts the checkout). |
| 1.4.1 Use of colour | ✅ | States also use text/icons (badges say "active", "suspended", "successful"), not colour alone. |
| 1.4.3 Contrast (minimum) | ✅ | Body text `#211a33` on `#f7f5fb` = 15.40:1; links `#6f42c1` on white = 6.51:1; muted copy `#5c636a` = 6.09:1 on white and 5.63:1 on the soft brand background; white on the accent `#0b7a5b` = 5.32:1. Values that failed in the first review were corrected. |
| 1.4.4 Resize text | ✅ | Layout uses relative units and `system-ui` fallbacks; content remains usable when the browser is zoomed to 200%. |
| 1.4.5 Images of text | ✅ | No text is rendered as an image. |
| 1.4.10 Reflow | ✅ | At 320-375 px the navbar collapses, cards stack and tables scroll inside `.table-responsive` without horizontal page scroll (`overflow-x: clip`). |
| 1.4.11 Non-text contrast | ✅ | Focus outlines and form borders use the primary colour with at least 3:1 against the adjacent background. |
| 1.4.12 Text spacing | ✅ | No fixed-height text containers; spacing overrides do not clip navigation or cards. |
| 1.4.13 Content on hover or focus | ⚠️ | Dismissible alerts, dropdowns and modals can be closed with a button or `Esc`; no tooltip carries essential information. |

## Operable

| Criterion | Status | Evidence |
| --- | --- | --- |
| 2.1.1 Keyboard | ✅ | Every action is a link, button or native form control; JS handlers use buttons, not clickable `div`s. |
| 2.1.2 No keyboard trap | ✅ | Modals use the Bootstrap focus trap and release focus on close; no custom trap exists. |
| 2.1.4 Character key shortcuts | ✅ | No single-character shortcuts are defined. |
| 2.2.1 Timing adjustable | ✅ | Only the session lifetime (120 min) and the Stripe checkout are time limited; both can be restarted. |
| 2.3.1 Three flashes | ✅ | No flashing or strobing content. |
| 2.4.1 Bypass blocks | ✅ | A "Skip to main content" link is the first focusable element; it targets `#main-content`. |
| 2.4.2 Page titled | ✅ | Every view sets `title` through the layout. |
| 2.4.3 Focus order | ✅ | Focus follows the DOM order; dialogs move focus inside and restore it on close. |
| 2.4.4 Link purpose | ✅ | Links use descriptive text (campaign titles, "View all campaigns", "Manage users") or an `aria-label` for icon-only controls. |
| 2.4.5 Multiple ways | ✅ | A campaign can be reached from the home page, from `/campaigns` with search, filters and sorting, from a category listing, from a creator profile, from notifications and from the links in the user feeds; the same page is therefore reachable by at least two independent paths. |
| 2.4.6 Headings and labels | ✅ | Descriptive headings per section and visible labels for all fields. |
| 2.4.7 Focus visible | ✅ | Explicit `:focus`/`:focus-visible` rules in `public/css/app.css` (navbar, buttons, forms, `<summary>`). |
| 2.4.11 Focus not obscured | ✅ | The sticky navbar is short and pages scroll with enough offset; the skip link lands on `main`. |
| 2.5.1 Pointer gestures | ✅ | No path or multi-point gestures. |
| 2.5.3 Label in name | ✅ | Visible button text matches the accessible name. |
| 2.5.4 Motion actuation | ✅ (not applicable) | The product never reads device motion or user motion: no shake, tilt or gesture-triggered action exists, so no alternative input is required. |
| 2.5.7 Dragging movements | ✅ | Media ordering and sliders do not exist; lists are reordered with explicit controls. |
| 2.5.8 Target size | ✅ | Buttons and links use Bootstrap sizes (≥ 24 px); icon buttons have padding. |

## Understandable

| Criterion | Status | Evidence |
| --- | --- | --- |
| 3.1.1 Language of page | ✅ | `<html lang="{{ app()->getLocale() }}">` renders `lang="en"`. |
| 3.1.2 Language of parts | ✅ | The product is English-only (restriction C02): campaign titles, comments and updates are written in English, and the few foreign strings are proper names (campaign and user names, "EUR") that do not need a `lang` override. |
| 3.2.1 On focus | ✅ | Focusing a control never submits or navigates. |
| 3.2.2 On input | ✅ | Forms are submitted explicitly; AJAX filters update the list without moving focus. |
| 3.2.3 Consistent navigation | ✅ | The same navbar and footer appear on every page, with the same order. |
| 3.2.4 Consistent identification | ✅ | The same icons and labels identify the same actions across pages. |
| 3.3.1 Error identification | ✅ | Inline `invalid-feedback` with `role="alert"`, `aria-invalid="true"` and `aria-describedby`; the error summary lists every field. |
| 3.3.2 Labels or instructions | ✅ | Visible labels, placeholders and contextual help on every guided field. |
| 3.3.3 Error suggestion | ✅ | Messages explain the fix ("Use at least 8 characters", "Choose a funding goal above 0"). |
| 3.3.4 Error prevention (legal/financial) | ✅ | The Stripe checkout is reviewable before payment and monetary contributions require confirmation; deleting an account or a campaign asks for confirmation. |

## Robust

| Criterion | Status | Evidence |
| --- | --- | --- |
| 4.1.1 Parsing | ✅ | Nu Html Checker reports 0 errors on home, campaigns, campaign details, profile, support, about and both admin pages. |
| 4.1.2 Name, role, value | ✅ | 186 `aria-*` attributes across the views; custom components use native elements; the confirmation modal has `role="dialog"` and each analytics chart exposes `role="img"` with an `aria-label` plus a data table. |
| 4.1.3 Status messages | ✅ | Flash messages use `role="status"`/`role="alert"`; the notification toast container uses `aria-live="polite"`. |

## Criteria that do not apply

The following level AA criteria were checked and are not applicable to this
product; they are listed so the review covers the whole standard.

| Criterion | Why it does not apply |
| --- | --- |
| 1.2.1 Audio-only and video-only (prerecorded) | The product publishes no audio or video; campaign media are images. |
| 1.2.2 Captions (prerecorded) | No video is embedded or uploaded. |
| 1.2.3 Audio description or media alternative | No video is embedded or uploaded. |
| 1.2.4 Captions (live) | No live audio or video streaming exists. |
| 1.2.5 Audio description (prerecorded) | No video is embedded or uploaded. |
| 1.4.2 Audio control | No audio plays automatically. |

## Keyboard walkthrough (manual)

The following flows were completed with the keyboard only: sign in → browse
campaigns → search/filter → open a campaign → like/support → comment → follow →
open notifications → view contributions → admin dashboard (including the chart
data tables, opened with `<summary>`) → suspend a campaign with the confirmation
modal → sign out. Focus was always visible and the skip link appeared on the
first `Tab` press.

## Issues found and fixed in this review

- Contrast of `--dp-accent-dark` and `--dp-muted` raised to WCAG AA.
- Skip-link added to `layouts/app.blade.php`.
- (Earlier) `role="dialog"` added to the confirmation modal and the CSRF field
  rendered without the invalid `autocomplete` attribute.

## Known limitations

- No testing with real screen readers (NVDA/VoiceOver) or users with
  disabilities was possible in this environment; semantics and ARIA usage were
  reviewed manually and with the Nu Html Checker.
- The Nu Html Checker reports informational messages about `aria-disabled` on
  Bootstrap pagination items and about `<article>` cards without a heading.
  They are not errors and do not prevent any task, but they are documented in
  `docs/validation/`.

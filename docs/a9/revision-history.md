# Revision history: changes to A2 and A7

This note lists the significant changes made to the requirements (A2) and to the
web resources specification (A7) since those artefacts were first submitted. It
is written so that it can be pasted into the A9 section of the project wiki.

## A2: Requirements and user interface

1. **Campaign sorting (US19).** The "relevance" option was replaced by **most
   active**, which orders campaigns by the combined activity of the last 30 days
   (valid monetary contributions, non-monetary support, comments and updates),
   with the most recent campaign as the tie-breaker.
2. **Campaign deadline filter (US19).** Besides the predefined ranges (open, next
   7 days, next 30 days, ended), the filter now accepts a concrete date
   (`YYYY-MM-DD`).
3. **New screens.** The interface gained the notifications page (with read/unread
   and type filters), the campaign media management page, the campaign backers
   page and creator contributions overview for creators, the creator comment
   feed, the feed of updates from campaigns the user participates in, the public
   suspension appeal form, the administration screens for user accounts,
   categories and appeals, and dedicated 403/404/419/500 pages.
4. **Guided forms (US06).** Form fields now consistently show a label,
   placeholder, contextual help and an inline, screen-reader-friendly error, and
   every form lists its validation errors in a summary at the top.
5. **User story ownership.** US45 and US46 were reassigned to Vasco Correia;
   US38 was moved to the "Authenticated User" section. All prototype and
   product stories as well as US23 (anonymous contributions) are implemented;
   US47 (Pay Contribution with Stripe) was reclassified as Innovation, and five
   new innovation stories (US48-US52) were added and distributed across the team
   (`Pedro Ribeiro`, `Gustavo Pinho`, `Vasco Correia`, `Lucas Tavares`), alongside
   the remaining innovation stories US03/US04 (Google OAuth) and US39
   (collaborative campaigns).
6. **Stripe payments (US47).** The innovation story US47 is now implemented:
   monetary contributions are paid through a hosted Stripe Checkout instead of
   a simulated transaction id, so the platform never stores payment credentials.
7. **Administration analytics (US51).** The administration dashboard now shows
   five charts: campaigns by status, top categories by amount raised, monthly
   monetary contributions and monthly campaign and user registrations. Chart.js is served from
   `public/js` (no CDN) and every chart has an equivalent data table for
   assistive technology.
8. **Campaign opening fee (US50).** A campaign only becomes visible and
   collectable after the creator pays a platform opening fee (5% of the goal,
   between 5.00 EUR and 250.00 EUR). The campaign form gained the draft state,
   the campaign page gained the payment panel, and the administration
   moderation screen refuses to activate a campaign whose fee is unpaid.
9. **Optional campaign cover (US52).** Campaigns may now have a cover image,
   uploaded and replaced by the creator, shown on the catalogue card, the
   campaign hero and the creator dashboards; campaigns without a cover keep the
   generated placeholder.
10. **E-mail notifications and password recovery (US48).** Every in-app
    notification is mirrored by e-mail and the password recovery link is
    delivered by the configured mail transport, so the product no longer needs
    the user to keep the page open to be informed.
11. **Asynchronous filtering.** Every filter page, the catalogue, the creator
    comment feed, the participating updates feed, the own contributions list
    and the administration lists, refreshes its results without a full page
    reload: form submissions are intercepted, search inputs are debounced,
    stale responses are dropped, the shareable URL is kept in sync and a reset
    link restores the default view.
12. **Home page and demonstration media.** The home page was reorganised
    around campaign discovery with active, recent and popular views, overfunded
    progress bars were capped for accessibility, and the seeded dataset now
    ships a generated cover, two screenshots, a press kit and, for even-numbered
    campaigns, a trailer for every campaign.
13. **Deadline automation and campaign lifecycle audit.** Campaigns close
    automatically at the Lisbon midnight that follows their deadline, recording
    the funding snapshot in a closure table, expired drafts can no longer be
    activated or reactivated, owners receive a closure e-mail and followers can
    opt in to a monthly digest e-mail of followed activity. Campaign management
    gained an explicit non-destructive archive route with serialized decisions,
    and the campaign details page gained keyboard-navigable tabs, paginated
    community activity and preserved scroll positions.

## A7: Web resources specification

The OpenAPI 3 document (`a7_openapi.yaml`) was updated to 62 documented paths
(77 operations) matching the Laravel route table 1:1, and now documents 70 paths
(87 operations) after the payment and collaboration additions. The changes
since the initial A7 submission include:

1. **Password recovery (M01):** `GET /forgot-password`, `POST /forgot-password`,
   `GET /reset-password/{token}` and `POST /reset-password`.
2. **Suspension appeals (M01/M05):** `GET/POST /appeal`, `GET /admin/appeals` and
   `POST /admin/appeals/{id}/review`.
3. **Campaign management (M03):** `PUT /campaigns/{id}`, `DELETE /campaigns/{id}`,
   `GET/POST /campaigns/{id}/media`, `DELETE /campaigns/{id}/media/{mediaId}`,
   `GET /campaigns/{id}/backers` and `GET /users/{id}/campaigns/contributions`.
4. **Community (M04):** `GET /users/{id}/comments`, `GET /users/{id}/updates`,
   `POST /campaigns/{id}/reports`, `POST /contributions/{id}/visibility`,
   AJAX JSON (`200`) responses on `R402`-`R405` (with `R402` documented as a
   toggle), and the notification resources `GET /users/{id}/notifications`,
   `GET /api/users/{id}/notifications`, `POST /notifications/{id}/read` and
   `POST /users/{id}/notifications/read-all`.
5. **Administration (M05):** RESTful `PUT`/`DELETE` routes for campaign
   moderation (`PUT /admin/campaigns/{id}/status`, `DELETE /admin/campaigns/{id}`),
   user accounts (`/admin/users`, `/admin/users/create`, `GET/PUT/DELETE /admin/users/{id}`,
   `/admin/users/{id}/edit`, `.../block`, `.../unblock`) and categories
   (`/admin/categories`, `/admin/categories/create`, `PUT/DELETE /admin/categories/{id}`,
   `/admin/categories/{id}/edit`).
6. **Campaign discovery (M02):** unified `/search` into `GET /campaigns` (`R202`).
7. **New schemas:** `NotificationType`, `Notification` and `CampaignUpdate`, plus
   the documented 403/404/422 responses for the new resources.
8. **Payments (US47):** `POST /campaigns/{id}/contributions` now answers with a
   303 redirect to Stripe, and two resources were added:
   `GET /campaigns/{id}/contributions/complete` (R528) and
   `POST /stripe/webhook` (R529).
9. **Platform support (US49):** `GET /support-platform` and
   `POST /support-platform/donate`, the official platform campaign shown on the
   home page and in the navigation, and the supporter tier fields on the user
   profile.
10. **Collaborative campaigns (US39):** `GET`/`POST /campaigns/{id}/collaborators`
    and `DELETE /campaigns/{id}/collaborators/{userId}`, plus the collaborator
    list on the campaign details resource.
11. **Campaign opening fee (US50):** `GET`/`POST /campaigns/{id}/opening-fee` and
    the `pay_opening_fee` flag on the campaign creation form, so a campaign is
    created as a draft until its fee is confirmed.
12. **Campaign cover (US52):** the optional `cover_image` upload on
    `POST /campaigns` and `PUT /campaigns/{id}`, the `remove_cover` flag and the
    resolved cover URL exposed by the campaign resources.
13. **Deadline semantics and digest preferences (US48):** campaign resources
    expose `deadline` as an inclusive calendar date with a human-readable
    `deadline_label`, and `PUT /users/{id}/following/digest` toggles the
    monthly digest preference for followed campaigns.

The specification was checked against the Laravel route table so that every
implemented route is documented and every documented path exists.

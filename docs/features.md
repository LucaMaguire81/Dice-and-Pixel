# Features

Dice & Pixel implements the five product modules of the LBAW project plus the
innovation stories the group chose. Every user story has a feature test under
`tests/Feature/`.

## M01 - Authentication and profile

- Registration, sign-in, sign-out and password recovery.
- Google OAuth sign-up and sign-in (US03, US04).
- Guided forms with client, server and database validation (US06).
- Profile view and edit (US29), account deletion with anonymisation (US30).
- Account-suspension appeal flow (US07).

## M02 - Campaign discovery

- Home page with recent and popular campaigns (US11, US20).
- Campaign catalogue with pagination (US16).
- Full-text search over campaigns (US18).
- Filtering and sorting, including a "most active" order (US19).
- Campaign details page with updates, comments and backers (US17).

## M03 - Campaign management

- Create, edit and delete or archive campaigns (US21, US32, US33).
- Post updates (US34) and manage the media gallery (US35).
- View backers and the contributions received (US31, US36).
- Collaborative campaigns with multiple owners (US39).
- Optional campaign cover image (US52).
- Campaign opening fee (US50).

## M04 - Community and contributions

- Monetary contributions paid through Stripe Checkout (US22, US47).
- Non-monetary support with a visibility toggle and anonymous mode (US23).
- Follow and unfollow campaigns (US24), with a followed-campaigns list (US28).
- Comments (US25) and comments on one's own campaigns (US37).
- Reports (US26) and the backer's contribution history (US27).
- Updates feed for campaigns the backer participates in (US38).
- In-app notifications with real-time delivery and mark-as-read (US45, US46).
- E-mail notifications and password recovery over real SMTP (US48).
- Platform support donations through an official campaign (US49).

## M05 - Administration

- Campaign moderation (US41) and review of inappropriate content (US42).
- Category management (US43) and user account management (US44).
- Analytics dashboard with charts (US51).
- Static pages: about, main features, FAQ and contacts (US12 to US15).

## Cross-cutting

- **Accessibility:** Bootstrap components with `aria-*` attributes, visible
  focus styles, a skip link and `role="alert"` validation messages.
- **Error handling:** custom 403, 404, 419 and 500 pages.
- **Validation:** enforced on the client (`public/js/app.js`), on the server
  (`app/Support/FormGuidance.php`) and in the database (`sql/a6_create.sql`).
- **Database logic:** full-text search, triggers and functions implement the
  business rules directly in PostgreSQL.

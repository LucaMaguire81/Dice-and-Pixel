# A9: Product artefacts

**Artefact:** A9, Product
**Product:** Dice & Pixel, crowdfunding for independent game creators
**Course:** LBAW 2026/27 · **Group:** 2644 · **Repository:** <https://gitlab.up.pt/lbaw/lbaw2627/lbaw2644>

This folder collects the supporting documents of the A9 product artefact. The
product itself, its setup instructions, demo credentials and the full user story
table are in the repository [`README.md`](../../README.md).

## Documents

| Document | Purpose |
| --- | --- |
| [`revision-history.md`](revision-history.md) | Changes made to A2 (requirements) and A7 (web resources specification). |
| [`usability-checklist.md`](usability-checklist.md) | Heuristic usability evaluation (Nielsen's ten heuristics and task checks). |
| [`accessibility-checklist.md`](accessibility-checklist.md) | WCAG 2.2 AA review, contrast measurements and keyboard walkthrough. |
| [`../validation/README.md`](../validation/README.md) | HTML and CSS validation reports for the product pages. |
| [`evaluation-checklist.md`](evaluation-checklist.md) | Map of every A9 evaluation item to the file or page that provides the evidence. |

## Product scope

- **Modules:** M01 authentication and profile, M02 campaign discovery, M03
  campaign management, M04 community, M05 administration and static pages.
- **Implemented user stories:** every `prototype` and `product` story, plus the
  `innovation` stories US03, US04, US23, US39, US47, US48, US49, US50, US51 and US52. The completion
  state per story is in the README table.
- **Technology:** PHP 8.3, Laravel 12, PostgreSQL 16, Bootstrap 5, Stripe
  Checkout, Pusher and Chart.js (all served from the application, no CDN).
- **Planned release:** tag `PA` in this repository and the image published in the
  group's GitLab Container Registry (see the README).

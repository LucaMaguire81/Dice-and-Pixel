# A9 validation reports

Reports for the product pages, generated on **2026-12-16** from `main`
(`abf32e5`, including the US51 analytics dashboard and A9 accessibility changes)
using the seeded test database. Routes that require authentication were rendered
with the demo backer or administrator account.

| Report | File | Tool | Result |
| --- | --- | --- | --- |
| HTML | [`html-validation.pdf`](html-validation.pdf) | [Nu Html Checker](https://validator.w3.org/nu/), vnu 26.12.12 | **0 errors**, 6 informational messages across 8 pages |
| CSS | [`css-validation.pdf`](css-validation.pdf) | [W3C CSS Validator](https://jigsaw.w3.org/css-validator/), CSS level 3 + SVG | **0 errors**, 24 warnings (CSS variables, vendor extensions and deprecated values) |

The HTML report covers `/`, `/campaigns`, `/campaigns/1`, `/users/4`,
`/support-platform`, `/about`, `/admin` and `/admin/users`. The remaining
informational messages are two `aria-disabled` warnings on Bootstrap pagination
items and four "article lacks heading" warnings on media and update cards.

## How the reports were generated

Laravel rendered each route through its HTTP kernel in the testing environment.
The demo account was set before the request where authentication was required.
Session tokens were redacted before the rendered HTML was submitted:

```bash
curl -sS -H 'Content-Type: text/html; charset=utf-8' \
  --data-binary @campaign-details.html \
  'https://validator.w3.org/nu/?out=json'
```

The project stylesheet `public/css/app.css` was submitted to the CSS validator
as a file with the `css3svg` profile:

```bash
curl -sS -F "file=@public/css/app.css;type=text/css" \
  -F 'output=json' -F 'profile=css3svg' \
  https://jigsaw.w3.org/css-validator/validator
```

The reports were generated from the validators’ JSON responses.

## Notes

- The HTML report refers to the rendered pages, so it also covers the shared
  layout (navigation, footer, modals, flash and toast containers).
- The CSS report covers the project stylesheet only. Third-party stylesheets
  (`bootstrap.min.css`, `bootstrap-icons.css`) are distributed by their authors
  and are not re-validated here.
- Contrast, keyboard navigation and ARIA usage are reviewed separately in
  [`../a9/accessibility-checklist.md`](../a9/accessibility-checklist.md).

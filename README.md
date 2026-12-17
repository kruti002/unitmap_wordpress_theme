# UnitMap

A Timber/Twig WordPress theme for an apartment property site. An interactive SVG floor plan colors each unit by availability; renters filter by bedrooms, bathrooms, rent, and move-in date via a custom REST route, compare units side by side, and request a tour — all with vanilla JS, no page reload and no jQuery.

![Home page with floor plan, filters, and unit cards](docs/screenshots/home-map.png)

## Features

- **Interactive SVG floor plan** — one focusable shape per unit, colored by availability, keyboard operable (Tab, Enter/Space).
- **REST filtering** — `unitmap/v1/units` supports beds, baths, max rent, available-after, available-now, floor, and sort. Vanilla JS repaints the list and map; active filters are mirrored to the URL (shareable, back-button aware).
- **Compare drawer** — select up to three units and compare them side by side.
- **Tour-request form** — embedded on each unit page and the Contact page. Nonce-protected `unitmap/v1/enquiry` route with server-side validation; submissions stored as a private `enquiry` post type.
- **Data model** — `unit` CPT, `floor` and `amenity` taxonomies, ACF fields saved as reproducible local JSON.
- **Pages** — home/map, floor view, unit detail, Floors index, About, Contact, themed 404, with a primary nav.
- **Accessible and fast** — Lighthouse 100 Accessibility / 100 Performance / 100 SEO (details below).

## Setup

Requires Local by WP Engine (or WordPress 6.0+ / PHP 7.4+), Composer, Node 18+, and the free Advanced Custom Fields plugin.

```bash
# from wp-content/themes/unitmap
composer install          # Timber v2 (from committed composer.lock)
npm install && npm run build

wp theme activate unitmap
wp plugin install advanced-custom-fields --activate   # field group auto-loads from acf-json/
wp rewrite flush                                       # /floors/ route + amenity taxonomy
wp eval-file bin/seed-units.php                        # 8 sample units across 2 floors
```

Optional: create the About and Contact pages so their nav links resolve.

```bash
wp post create --post_type=page --post_title="About"   --post_name="about"   --post_status=publish
wp post create --post_type=page --post_title="Contact" --post_name="contact" --post_status=publish
```

`vendor/`, `node_modules/`, and `assets/` are gitignored and rebuilt by `composer install` / `npm run build`. Use `npm run dev` for watch mode.

## Architecture

```
inc/
  post-types.php          'unit' + 'enquiry' CPTs
  taxonomies.php          'floor' + 'amenity' taxonomies
  unit-data.php           availability derivation + normalized unit arrays
  rest.php                /units route; build_units_query_args() is the testable filter core
  enquiry.php             /enquiry route; validate_enquiry() is the testable validator
  routes.php              virtual /floors/ route
  controllers/            one context controller per page type (Base holds shared context + nav)
templates/                Twig: base + page templates + partials (unit-card, filter-bar, svg-map, enquiry-form, …)
src/{scss,js}/            SCSS + vanilla ES modules (map, filter, compare, enquiry)
acf-json/                 ACF field group as versioned JSON
tests/                    PHPUnit (RestUnitsTest, EnquiryTest)
```

Each WP template loader (`single-unit.php`, `taxonomy-floor.php`, `page-*.php`, `404.php`) instantiates a controller that builds the Timber context and renders a Twig template. Availability is derived once in `unit-data.php` (past/today = available, future = coming soon, empty = leased) and the same normalized array drives the map color, the card, and the REST response. Availability is always shown as color **and** text.

### REST API

```
GET  /wp-json/unitmap/v1/units?beds=2&baths=1.5&max_rent=2000&available_after=20250301&available_now=1&floor=floor-2&sort=rent_asc
POST /wp-json/unitmap/v1/enquiry        header: X-WP-Nonce   body: { name, email, message, unit }
```

`units` returns `{ count, units[] }`. `sort` is whitelisted (`rent_asc|rent_desc|size_asc|size_desc`). `enquiry` returns `201` on success, `422` with field errors on validation failure, `403` on a bad nonce.

## Tests

```bash
composer install && ./vendor/bin/phpunit
```

**30 tests, 65 assertions** against PHP 8.3 / PHPUnit 9.6; all theme files pass `php -l`. CI (`.github/workflows/ci.yml`) runs the suite on PHP 7.4 / 8.1 / 8.3 and the Webpack build on every push and PR.

The pure logic — `build_units_query_args()`, `derive_availability()`, `validate_enquiry()` — is tested without a database; the bootstrap stubs the few WP functions needed, or loads the full WP test suite when `WP_TESTS_DIR` is set. Coverage includes every filter and sort option (including rejecting an injection-style `sort`), the three availability states, and enquiry validation (missing/malformed fields, trimming, id coercion).

## Accessibility & performance

Lighthouse (mobile, v13.8), run against the Local site:

| | Home | Unit detail | Contact |
|---|:---:|:---:|:---:|
| Performance | 100 | 98 | 100 |
| Accessibility | 100 | 100 | 100 |
| Best Practices | 78\* | 78\* | 78\* |
| SEO | 100 | 100 | 100 |

Map page: FCP/LCP 0.9 s, TBT 0 ms, CLS 0.

\* Best Practices is capped at 78 only by `is-on-https` — Local serves plain HTTP; it reaches 100 on any HTTPS host.

Accessibility: unit shapes are keyboard reachable with visible focus and ARIA labels ("Unit 204, 2 bed, Available Mar 1"); the current nav item uses `aria-current`; filter results are announced via `aria-live`; form inputs have labels with `aria-describedby` errors and focus moves to the first error on failure. Availability colors and pill text meet WCAG AA contrast. Performance: lazy-loaded images, minified bundles, a non-render-blocking web font, and per-page title/meta/Open Graph tags.

## Notes on AI-assisted development

AI tools scaffolded much of the theme; notable corrections made during review:

1. **Stale filter values on reset** — the `reset` handler read inputs before the browser cleared them; deferred to the next tick.
2. **Date compared as a string** — `available_after` used the default string comparison; changed to `NUMERIC` (dates stored as `Ymd`).
3. **Unknown `trans` filter** — a template used `{{ 'bed'|trans }}`, which Timber v2 doesn't provide; replaced with the `__()` i18n function.
4. **Duplicate ids across repeated forms** — embedding the enquiry form twice collided on `id`/`aria-describedby`; refactored to a shared partial that generates a unique id per instance.

## Demo

A 60-second screen recording of the map, filtering, keyboard navigation, compare drawer, and a tour request is the remaining deliverable. Screenshots of the key screens are in `docs/screenshots/`.

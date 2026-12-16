# UnitMap

A Timber/Twig WordPress theme for an apartment property website. It renders a clickable floor plan where each unit is colored by availability, and renters filter units by bedrooms, rent, and move-in date through a custom REST route — updated with vanilla JS, no page reload and no jQuery.

## Status

| Day | Scope | State |
|-----|-------|-------|
| 1 | Setup, `unit` CPT, `floor` taxonomy, ACF fields, first Twig templates | Done |
| 2 | SVG map + unit detail page | Done (demo grid SVG) |
| 3 | REST route, JS filtering, PHPUnit tests (14 passing) | Done |
| 4 | Accessibility (Lighthouse a11y 100) + performance pass; Lighthouse scores recorded | Done |
| 5 | README + CI done; demo GIF pending | Partial |

## Setup

### Requirements
- [Local by WP Engine](https://localwp.com/) (or any WordPress 6.0+ with PHP 7.4+)
- Composer (for Timber)
- Node.js 18+ and npm (for the build)
- Advanced Custom Fields (free) plugin

### Steps
1. Create a site in Local by WP Engine.
2. Put this theme in `wp-content/themes/unitmap` (clone the repo there).
3. Install PHP deps: from the theme folder, `composer install` (pulls Timber v2).
4. Install build deps and build assets: `npm install` then `npm run build`.
5. Activate the **UnitMap** theme in WP admin.
6. Install and activate **Advanced Custom Fields**. The field group loads automatically from `acf-json/` — no manual field setup.
7. Seed sample data (optional): from the WordPress root, `wp eval-file wp-content/themes/unitmap/bin/seed-units.php`.
8. Set a static front page, or visit the Units archive, to see the property home.

### Build commands
- `npm run build` — production build, minified bundles to `assets/`.
- `npm run dev` — watch mode for development.

## Architecture

```
unitmap/
├── functions.php            # bootstrap: Timber init, require data model + REST + controllers, enqueue assets, ACF JSON points
├── inc/
│   ├── post-types.php       # register 'unit' CPT
│   ├── taxonomies.php       # register 'floor' taxonomy
│   ├── unit-data.php        # availability derivation + normalized unit arrays (shared by controllers and REST)
│   ├── rest.php             # unitmap/v1/units route; build_units_query_args() is the testable filter core
│   └── controllers/         # one PHP context controller per page
├── acf-json/                # ACF field group as JSON (reproducible, version-controlled)
├── templates/               # Twig: base + home/floor/unit + partials (unit-card, filter-bar, map-legend, svg-map)
├── src/{scss,js}/           # SCSS + vanilla ES modules (map.js, filter.js)
├── assets/                  # built, minified output (gitignored; run npm run build)
├── bin/seed-units.php       # WP-CLI sample data
├── tests/                   # PHPUnit: REST filter logic + availability
└── *.php                    # WP template loaders that invoke the controllers
```

### How it fits together
- **Data model.** A `unit` post type carries ACF fields (beds, baths, square feet, rent, availability date, floor-plan image, map shape ID). A hierarchical `floor` taxonomy groups units. The ACF field group lives in `acf-json/group_unitmap_details.json` so anyone cloning the repo reproduces the exact fields.
- **Controllers.** Each WP template file (`index.php`, `single-unit.php`, `taxonomy-floor.php`) instantiates a controller in `inc/controllers/`. The controller builds the Timber context and renders a Twig template. Shared context (site name, REST URL, legend) lives in `Base_Controller`.
- **Templates.** All markup is Twig. The three pages extend `base.twig` and compose the reusable partials.
- **Availability.** Derived once in `unit-data.php` from the availability date: a past/today date is *available*, a future date is *coming soon*, an empty date is *leased*. The same normalized array drives the map color, the card, and the REST response, so the three never disagree. Each state carries both a color and a text label.
- **Map.** `svg-map.twig` renders an inline SVG with one focusable `<g>` per unit. `map.js` handles click and Enter/Space to open the unit. After a filter, `filter.js` calls `updateMap()` to dim units that no longer match.
- **Filtering.** The filter bar's inputs are read by `filter.js`, which builds a query string, calls `GET /wp-json/unitmap/v1/units`, and repaints the list and map from the JSON. `build_units_query_args()` translates filters into a `WP_Query` meta/tax query and is unit-tested directly.

### REST route
```
GET /wp-json/unitmap/v1/units?beds=2&max_rent=2000&available_after=20250301&floor=floor-2
```
- `beds` — minimum bedrooms (`>=`)
- `max_rent` — maximum monthly rent (`<=`)
- `available_after` — only units available on/after this date (`Ymd`)
- `floor` — floor term slug

Returns `{ "count": n, "units": [ ... ] }` with normalized unit objects.

## Tests

PHPUnit tests cover the REST filtering logic and availability derivation — the parts worth protecting from regressions.

```
composer install          # installs PHPUnit 9 + polyfills
./vendor/bin/phpunit      # runs tests/RestUnitsTest.php
```

Verified locally against PHP 8.3 with PHPUnit 9.6: **14 tests, 32 assertions, all passing**, and all theme PHP files pass `php -l`. CI (`.github/workflows/ci.yml`) re-runs these on PHP 7.4 / 8.1 / 8.3 and runs the Webpack build on every push and PR.

The bootstrap (`tests/bootstrap.php`) runs in two modes. If a WordPress test suite is configured (`WP_TESTS_DIR`), it loads the full framework. Otherwise it stubs the handful of WP functions the pure logic needs, so the filter-logic tests run with no database. `build_units_query_args()` and `derive_availability()` are pure functions by design, which is what makes this possible.

Covered cases: no filters, each filter in isolation (beds, max_rent, available_after, floor), combined filters with AND relation, zero-value inputs treated as "no filter", the three availability states, date sanitization, and the ARIA label shape.

## Accessibility (checklist — Day 4)

- [x] Every unit shape is keyboard reachable (`tabindex="0"`, `role="link"`).
- [x] Enter/Space activates a unit shape.
- [x] Visible focus indicator (`:focus-visible` outline on cards and SVG shapes).
- [x] ARIA labels like "Unit 204, 2 bed, Available Mar 1" on shapes and card links.
- [x] Availability shown by color **and** text, never color alone.
- [x] Skip link to main content.
- [x] Availability colors chosen for WCAG AA contrast (Lighthouse `color-contrast` audit passes).
- [x] Verified against Local site: Lighthouse Accessibility **100/100**, 27 accessibility audits pass (including `color-contrast`, `link-name`, `tabindex`, `aria-*`, `select-name`, `skip-link`).

One Lighthouse advisory, `label-content-name-mismatch`, is reported on the SVG unit shapes and reviewed as a false positive: each shape's accessible name comes from an explicit `aria-label` plus a matching `<title>` element ("Unit 204, 2 bed, Available Mar 1"), and the visible in-shape text is marked `aria-hidden`. The accessible name is correct; the heuristic flags it because the shape still contains visible text. It does not lower the 100 score.

## Performance / SEO (Day 4)

- [x] Floor-plan images lazy-loaded (`loading="lazy" decoding="async"`).
- [x] Bundles minified in production (`npm run build`): CSS ~4.8 KB, JS ~2.6 KB.
- [x] Per-unit `<title>` via `title-tag` support; description + Open Graph meta on unit pages; meta description on the home/archive page.
- [x] Lighthouse run against the Local site (headless Chrome). Reports saved in `lighthouse/`.

Lighthouse scores (`http://unitmap.local`, mobile emulation, Lighthouse 13.8):

| Metric | Home / map (`/units/`) | Unit detail (`/units/unit-102/`) |
|--------|:---:|:---:|
| Performance | 100 | 100 |
| Accessibility | 100 | 100 |
| Best Practices | 78* | 78* |
| SEO | 100 | 100 |

Key metrics on the map page: FCP 0.9 s, LCP 0.9 s, Total Blocking Time 0 ms, CLS 0, Speed Index 0.9 s.

*Best Practices is held at 78 solely by `is-on-https` / `redirects-http` — Local serves the site over plain HTTP. Both audits pass on any HTTPS host, which would raise Best Practices to 100. This is an environment limitation, not a theme issue.

**"Before" baseline.** The theme was built accessible and performant from the start, so there is no degraded "before" to contrast against — the first Lighthouse run already scored as above. The meaningful before/after is the SEO fix during this pass: the home/archive page had no meta description (SEO 91), and adding one brought it to 100.

## AI-assisted workflow notes

AI tools scaffolded most of this theme. Two places the generated output was wrong and I corrected it:

1. **Form reset read stale values.** The first draft of `filter.js` re-read the filter inputs inside the `reset` event handler and sent them to the REST route. The browser fires `reset` *before* it clears the fields, so the request still carried the old filter values. Fixed by deferring the re-read to the next tick (`setTimeout(applyFilters, 0)`) so it runs after the native reset has cleared the inputs.

2. **Availability date compared as a string.** The generated `meta_query` for `available_after` left the comparison as the default (string `CHAR`) type. With dates stored as `Ymd`, a string `>=` compare is only correct by accident of fixed width and breaks the moment the format varies. Changed the clause to `'type' => 'NUMERIC'` so the date comparison is numeric and intentional, matching how `beds` and `rent` are compared. This is also why the ACF date field's `return_format` is pinned to `Ymd`.

## Demo

(60-second GIF/video — Day 5.)
```

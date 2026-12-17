# UnitMap

A Timber/Twig WordPress theme for an apartment property website. It renders a clickable floor plan where each unit is colored by availability, and renters filter units by bedrooms, bathrooms, rent, and move-in date through a custom REST route — updated with vanilla JS, no page reload and no jQuery. Renters can compare units side by side and request a tour through a nonce-protected form that stores submissions in WordPress.

## Features

- **Interactive SVG floor plan** — one focusable shape per unit, colored by availability, keyboard operable (Tab + Enter/Space).
- **REST-driven filtering** — `unitmap/v1/units` with bedrooms, bathrooms, max rent, available-after, available-now, floor, and sort. Vanilla JS repaints the list and map with no reload.
- **URL-synced filters** — the active filters live in the query string, so a filtered view is shareable and the browser back button works.
- **Compare drawer** — pick up to three units and compare them side by side.
- **Tour-request form** — embedded on each unit page and on a dedicated Contact page. Nonce-protected `unitmap/v1/enquiry` REST route with server-side validation; submissions stored as a private `enquiry` post type, visible in wp-admin.
- **Pages** — property home / map, floor view, unit detail, Floors index, About, Contact, and a themed 404.
- **Data model** — `unit` CPT, `floor` + `amenity` taxonomies, ACF fields saved as reproducible local JSON.
- **Accessible and fast** — Lighthouse 100 Accessibility / 100 Performance / 100 SEO on every page (see below).

## Status

| Area | State |
|------|-------|
| Setup, `unit` CPT, `floor`/`amenity` taxonomies, ACF fields | Done |
| Timber/Twig templates + per-page PHP controllers | Done |
| Interactive SVG map + unit detail | Done |
| REST filtering (7 params) + URL sync + compare drawer | Done |
| Contact / tour-request form (REST POST, stored, validated) | Done |
| Extra pages: Floors index, About, Contact, 404, primary nav | Done |
| Accessibility + performance pass, Lighthouse recorded | Done |
| PHPUnit (30 tests) + CI on PHP 7.4 / 8.1 / 8.3 | Done |
| README | Done |
| 60-second demo GIF/video | Pending (screen recording) |

## Setup

### Requirements
- [Local by WP Engine](https://localwp.com/) (or any WordPress 6.0+ with PHP 7.4+)
- Composer (for Timber)
- Node.js 18+ and npm (for the build)
- Advanced Custom Fields (free) plugin

### Steps
1. Create a site in Local by WP Engine.
2. Put this theme in `wp-content/themes/unitmap` (clone the repo there).
3. Install PHP deps: from the theme folder, `composer install` (installs Timber v2 from the committed `composer.lock`).
4. Install build deps and build assets: `npm install` then `npm run build`.
5. Activate the **UnitMap** theme (`wp theme activate unitmap`).
6. Install and activate **Advanced Custom Fields** (`wp plugin install advanced-custom-fields --activate`). The field group loads automatically from `acf-json/` — no manual field setup.
7. Flush rewrites so the `/floors/` route and the `amenity` taxonomy resolve: `wp rewrite flush`.
8. Seed sample units and floors: `wp eval-file bin/seed-units.php` (8 units across 2 floors, spanning all three availability states).
9. (Optional) Create the About and Contact pages so the nav links resolve:
   ```
   wp post create --post_type=page --post_title="About" --post_name="about" --post_status=publish
   wp post create --post_type=page --post_title="Contact" --post_name="contact" --post_status=publish
   ```
10. (Optional) Seed amenities onto the units:
    ```
    wp eval "$t=['In-unit laundry','Balcony','Parking','Pet friendly','Dishwasher']; foreach($t as $x){wp_create_term($x,'amenity');} foreach(get_posts(['post_type'=>'unit','numberposts'=>-1]) as $i=>$p){wp_set_object_terms($p->ID,array_slice($t,0,($i%3)+2),'amenity');}"
    ```
11. Visit `/units/` for the property home, or set it as the static front page.

> **Note on the local setup used while building:** the theme folder in Local is a symlink to this repo, so a single source of truth drives both. `composer.lock` is committed so the exact Timber version reproduces; `vendor/`, `node_modules/`, and `assets/` are gitignored and rebuilt by `composer install` / `npm run build`.

### Build commands
- `npm run build` — production build, minified bundles to `assets/`.
- `npm run dev` — watch mode for development.

## Architecture

```
unitmap/
├── functions.php                     # bootstrap: Timber init, requires, menu + ACF JSON points, asset enqueue
├── inc/
│   ├── post-types.php                # register 'unit' + 'enquiry' CPTs
│   ├── taxonomies.php                # register 'floor' + 'amenity' taxonomies
│   ├── unit-data.php                 # availability derivation + normalized unit arrays (shared everywhere)
│   ├── rest.php                      # unitmap/v1/units route; build_units_query_args() is the testable filter core
│   ├── enquiry.php                   # unitmap/v1/enquiry POST; validate_enquiry() is the testable validator
│   ├── routes.php                    # virtual /floors/ route (rewrite + template_redirect)
│   └── controllers/                  # one PHP context controller per page type
│       ├── class-base-controller.php #   shared context + nav
│       ├── class-home-controller.php
│       ├── class-floor-controller.php
│       ├── class-floors-controller.php
│       ├── class-unit-controller.php
│       ├── class-page-controller.php #   generic Page + 404
│       └── class-contact-controller.php
├── acf-json/                         # ACF field group as JSON (reproducible, version-controlled)
├── templates/                        # Twig
│   ├── base.twig                     #   layout + header nav + footer
│   ├── home.twig floor.twig floors.twig unit.twig about.twig contact.twig page.twig 404.twig
│   └── partials/                     #   unit-card, filter-bar, map-legend, svg-map, icon, enquiry-form
├── src/{scss,js}/                    # SCSS + vanilla ES modules (map, filter, compare, enquiry)
├── assets/                           # built, minified output (gitignored; run npm run build)
├── bin/seed-units.php                # WP-CLI sample data
├── tests/                            # PHPUnit: RestUnitsTest + EnquiryTest
├── .github/workflows/ci.yml          # PHPUnit matrix + Webpack build
└── *.php                             # WP template loaders that invoke the controllers
```

### How it fits together
- **Data model.** A `unit` post type carries ACF fields (beds, baths, square feet, rent, availability date, floor-plan image, map shape ID). A hierarchical `floor` taxonomy groups units; a flat `amenity` taxonomy tags them. A private `enquiry` post type stores tour requests. The ACF field group lives in `acf-json/group_unitmap_details.json` so anyone cloning the repo reproduces the exact fields.
- **Controllers.** Each WP template file (`index.php`, `single-unit.php`, `taxonomy-floor.php`, `page-*.php`, `404.php`) instantiates a controller in `inc/controllers/`. The controller builds the Timber context and renders a Twig template. Shared context (site name, REST URL, primary nav, legend) lives in `Base_Controller`.
- **Templates.** All markup is Twig. Pages extend `base.twig` and compose reusable partials. The tour-request form is a single `enquiry-form.twig` partial used by both the unit page and the Contact page.
- **Availability.** Derived once in `unit-data.php` from the availability date: a past/today date is *available*, a future date is *coming soon*, an empty date is *leased*. The same normalized array drives the map color, the card, and the REST response, so the three never disagree. Each state carries both a color and a text label.
- **Map.** `svg-map.twig` renders an inline SVG with one focusable `<g>` per unit. `map.js` handles click and Enter/Space to open the unit. After a filter, `filter.js` calls `updateMap()` to dim units that no longer match.
- **Filtering.** `filter.js` reads the filter bar, builds a query string, calls `GET /wp-json/unitmap/v1/units`, repaints the list and map from the JSON, and mirrors the filters into the page URL (shareable + back-button aware). `build_units_query_args()` translates filters into a `WP_Query` meta/tax query and is unit-tested directly.
- **Compare.** `compare.js` keeps a small selection set, reads card data straight from the DOM, and renders a fixed bottom drawer. It re-syncs after each filter re-render via a `MutationObserver`.
- **Enquiries.** The Contact page and each unit page embed `enquiry-form.twig`. `enquiry.js` supports multiple forms per page, wiring unique `aria-describedby` ids per instance, and POSTs JSON to `unitmap/v1/enquiry` with the `X-WP-Nonce` header. The route verifies the nonce, re-validates server-side via `validate_enquiry()`, and stores a sanitized `enquiry` post.

### REST routes

**Units (filtering):**
```
GET /wp-json/unitmap/v1/units?beds=2&baths=1.5&max_rent=2000&available_after=20250301&available_now=1&floor=floor-2&sort=rent_asc
```
- `beds` — minimum bedrooms (`>=`)
- `baths` — minimum bathrooms (`>=`, half-steps)
- `max_rent` — maximum monthly rent (`<=`)
- `available_after` — only units available on/after this date (`Ymd`)
- `available_now` — `1` for units available today or earlier
- `floor` — floor term slug
- `sort` — `rent_asc` · `rent_desc` · `size_asc` · `size_desc` (whitelisted; default is by unit number)

Returns `{ "count": n, "units": [ ... ] }` with normalized unit objects.

**Enquiry (tour request):**
```
POST /wp-json/unitmap/v1/enquiry        (header: X-WP-Nonce)
Body: { "name": "...", "email": "...", "message": "...", "unit": 102 }
```
Returns `201 { ok: true }` on success, `422 { ok: false, errors: {...} }` on validation failure, `403` on a missing/invalid nonce. Stores a private `enquiry` post visible in wp-admin.

## Tests

PHPUnit tests cover the REST filtering logic, availability derivation, and enquiry validation — the pure logic worth protecting from regressions.

```
composer install          # installs PHPUnit 9 + polyfills
./vendor/bin/phpunit      # runs tests/
```

Verified locally against PHP 8.3 with PHPUnit 9.6: **30 tests, 65 assertions, all passing**, and all theme PHP files pass `php -l`. CI (`.github/workflows/ci.yml`) re-runs these on PHP 7.4 / 8.1 / 8.3 and runs the Webpack build on every push and PR.

The bootstrap (`tests/bootstrap.php`) runs in two modes. If a WordPress test suite is configured (`WP_TESTS_DIR`), it loads the full framework. Otherwise it stubs the handful of WP functions the pure logic needs, so the tests run with no database. `build_units_query_args()`, `derive_availability()`, and `validate_enquiry()` are pure functions by design, which is what makes this possible.

**`RestUnitsTest`** (21 tests): no filters; each filter in isolation (beds, baths, max_rent, available_after, available_now, floor); combined filters with AND relation; zero-value inputs treated as "no filter"; each sort option and an unknown sort falling back to default; the three availability states; date and sort sanitization (including rejecting an injection-style `sort`); and the ARIA label shape.

**`EnquiryTest`** (9 tests): a valid payload; missing name; missing and malformed email; too-short and too-long message; unit id coercion; field trimming; and the email validator.

## Accessibility

- [x] Every unit shape is keyboard reachable (`tabindex="0"`, `role="link"`).
- [x] Enter/Space activates a unit shape.
- [x] Visible focus indicator (`:focus-visible` outline on cards, shapes, inputs, and buttons).
- [x] ARIA labels like "Unit 204, 2 bed, Available Mar 1" on shapes and card links.
- [x] Availability shown by color **and** text, never color alone (dot + label pill).
- [x] Skip link to main content.
- [x] Primary nav marks the current page with `aria-current="page"`.
- [x] Filter status announced via an `aria-live` region; sort/toggle are native controls.
- [x] Tour-request form: every input has a `<label>`, errors are tied to inputs with `aria-describedby` and announced with `role="alert"`, focus moves to the first error on failure.
- [x] Availability colors (and the darker pill-text shades) chosen for WCAG AA contrast.
- [x] Verified against the Local site: Lighthouse Accessibility **100/100** on home, unit, and contact pages (`color-contrast`, `link-name`, `tabindex`, `aria-*`, `select-name`, `label`, `skip-link` all pass).

One Lighthouse advisory, `label-content-name-mismatch`, is reported on the SVG unit shapes and reviewed as a false positive: each shape's accessible name comes from an explicit `aria-label` plus a matching `<title>` element ("Unit 204, 2 bed, Available Mar 1"), and the visible in-shape text is marked `aria-hidden`. The accessible name is correct; the heuristic flags it because the shape still contains visible text. It does not lower the 100 score.

## Performance / SEO

- [x] Floor-plan images lazy-loaded (`loading="lazy" decoding="async"`).
- [x] Bundles minified in production (`npm run build`): CSS ~16 KB, JS ~4 KB (gzipped much smaller).
- [x] Web font (Inter) loaded non-render-blocking; the system-font stack paints immediately.
- [x] Per-unit `<title>` via `title-tag` support; description + Open Graph meta on unit pages; meta descriptions on home, floors, about, and contact.
- [x] Lighthouse run against the Local site (headless Chrome). Reports saved in `lighthouse/`.

Lighthouse scores (`http://unitmap.local`, mobile emulation, Lighthouse 13.8):

| Metric | Home / map (`/units/`) | Unit detail (`/units/unit-102/`) | Contact (`/contact/`) |
|--------|:---:|:---:|:---:|
| Performance | 100 | 98 | 100 |
| Accessibility | 100 | 100 | 100 |
| Best Practices | 78* | 78* | 78* |
| SEO | 100 | 100 | 100 |

Key metrics on the map page: FCP 0.9 s, LCP 0.9 s, Total Blocking Time 0 ms, CLS 0, Speed Index 0.9 s.

*Best Practices is held at 78 solely by `is-on-https` / `redirects-http` — Local serves the site over plain HTTP. Both audits pass on any HTTPS host, which would raise Best Practices to 100. This is an environment limitation, not a theme issue.

**Before / after.** The theme was built accessible and performant from the start, so there is no degraded baseline to contrast against — the first Lighthouse run already scored 100/100 on Performance and Accessibility. The meaningful before/after came from two fixes during the audit pass:
- The home/archive page had no meta description (SEO 91 → **100** after adding one).
- The richer availability pills briefly regressed `color-contrast` (A11y 97 → **100** after darkening the pill text to AA-compliant shades).

## Pages

| Route | Template | Controller |
|-------|----------|------------|
| `/units/` (or front page) | `home.twig` | `Home_Controller` |
| `/units/<slug>/` | `unit.twig` | `Unit_Controller` |
| `/floor/<slug>/` | `floor.twig` | `Floor_Controller` |
| `/floors/` | `floors.twig` | `Floors_Controller` (virtual route) |
| `/about/` | `about.twig` | `Page_Controller` |
| `/contact/` | `contact.twig` | `Contact_Controller` |
| any 404 | `404.twig` | `Page_Controller` |

The primary nav (Units · Floors · About · Contact) uses a WordPress menu assigned to the `primary` location, with a sensible hardcoded fallback so the theme navigates out of the box.

## Screenshots

| Home / interactive map | Unit detail + tour form |
|---|---|
| ![Home page with stats, filter bar, floor plan, and unit cards](docs/screenshots/home-map.png) | ![Unit detail with price card, stat tiles, amenities, and embedded tour-request form](docs/screenshots/unit-detail.png) |

| Floors index | About |
|---|---|
| ![Floors index with per-floor availability](docs/screenshots/floors.png) | ![About page with property info card](docs/screenshots/about.png) |

## AI-assisted workflow notes

AI tools scaffolded most of this theme. A few places the generated output was wrong and I corrected it:

1. **Form reset read stale values.** The first draft of `filter.js` re-read the filter inputs inside the `reset` event handler and sent them to the REST route. The browser fires `reset` *before* it clears the fields, so the request still carried the old filter values. Fixed by deferring the re-read to the next tick (`setTimeout(applyFilters, 0)`).

2. **Availability date compared as a string.** The generated `meta_query` for `available_after` left the comparison as the default (string `CHAR`) type. With dates stored as `Ymd`, a string `>=` compare is only correct by accident of fixed width. Changed the clause to `'type' => 'NUMERIC'`, matching how `beds` and `rent` are compared — which is also why the ACF date field's `return_format` is pinned to `Ymd`.

3. **A Twig filter that Timber doesn't register.** A card template used `{{ 'bed'|trans }}`; Timber v2 has no `trans` filter, so the page threw a fatal `Unknown "trans" filter`. Replaced with the `__()` i18n function used consistently elsewhere.

4. **Duplicate element ids across repeated forms.** When the tour-request form was embedded on both the unit page and the Contact page, the AI's id-based label/error wiring (`id="err-name"`, `aria-describedby="err-name"`) would collide and break the screen-reader association. Refactored to a shared partial with `data-error` attributes, and had `enquiry.js` generate a unique id per form instance at init so `aria-describedby` stays valid.

## Demo

A 60-second screen recording of the map, filtering, keyboard navigation, compare drawer, and a tour request is the remaining deliverable (screen capture of the running Local site). The screenshots above show the key screens in the meantime.
```

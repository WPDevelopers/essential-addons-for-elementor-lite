---
description: E2E testing workflow with Playwright
paths:
  - "tests/**/*"
---

# E2E Testing

## Setup & Run

```bash
npm run test:setup   # First-time setup (installs WP, seeds data)
npm run test:reset   # Clean slate (wipes DB, re-seeds)
npm run test:e2e     # Run all E2E specs
```

Test site: `http://localhost:8888` — WP admin at `/wp-admin` (`admin` / `password`)

### `wp-env start` fails with "Allowed memory size of 134217728 bytes exhausted"

WP-CLI needs more than PHP's default 128 MB once Elementor and WooCommerce are loaded, so `.wp-env.json` sets `WP_MEMORY_LIMIT` to `512M`. An environment created before that setting cannot pick it up: `wp-env start` runs a WP-CLI command that loads the plugins before it writes the config. Run `npm run test:reset` once to rebuild it.

## Directory Structure

```
tests/e2e/
├── specs/           # Playwright spec files (*.spec.ts)
├── templates/       # Elementor JSON page templates per widget
├── utils/seed.sh    # DB seeding script
├── utils/seed-woo.php # WooCommerce products for the Woo specs (run by seed.sh)
├── utils/seed-woo-catalog.php  # WooCommerce terms, products and pages (run by seed.sh)
├── mu-plugins/      # Must-use plugins for test environment
├── global-setup.ts  # Playwright global setup
└── playwright.config.ts
```

## Adding a Widget Test

1. Export an Elementor page with the widget as JSON → `tests/e2e/templates/{widget-slug}.json`
2. Register the page in `tests/e2e/utils/seed.sh`
3. Write a spec in `tests/e2e/specs/{widget-slug}.spec.ts`
4. Verify visually on `http://localhost:8888` before marking done

## WooCommerce Specs

`.wp-env.json` installs WooCommerce and `seed.sh` runs `utils/seed-woo.php`, which creates these products:

| SKU | Product |
|-----|---------|
| `eael-e2e-simple` | Simple |
| `eael-e2e-variable` | Variable, one variation |
| `eael-e2e-sold-individually` | Simple, sold individually: a second add to the same cart is refused |
| `eael-e2e-protected` | Simple, password-protected |
| `eael-e2e-protected-variable` | Variable, password-protected, one variation |
| `eael-e2e-grouped` | Grouped: `eael-e2e-simple` and `eael-e2e-protected` |

The password of the protected products is `eael-e2e-password`.

Look products up by SKU through the Store API (`/wp-json/wc/store/v1/products?sku=...`) instead of hard-coding IDs. `specs/woo-add-to-cart-ajax.spec.ts` is the reference for API-level tests of an AJAX handler, `specs/woo-quick-view.spec.ts` for a browser test on the seeded Product Grid page (`/woo-product-grid-test/`).

A nonce that a widget prints only on a page the specs cannot easily build is served by `mu-plugins/e2e-setup.php` (`/wp-json/eael-e2e/v1/woo-add-to-cart-nonce`).

A widget with Source = Dynamic builds its query from the archive being viewed, so it must render inside a real archive request, and the test site has no Elementor Pro archive template. `mu-plugins/e2e-dynamic-archive.php` prints the seeded page `/woo-product-grid-dynamic-test/` inside any archive or search request that sends `eael_e2e_dynamic_archive=1`. `specs/woo-dynamic-source-archive.spec.ts` is the reference.

A page whose widget settings need IDs that only exist after seeding (term IDs, product IDs) cannot be a static template. Put a placeholder in the template JSON and create the page from a PHP seed file that replaces it, the way `utils/seed-woo-catalog.php` does with `__EAEL_E2E_CAT_APPAREL__`.

## Rule

**Always verify fixes visually on the test site before marking a task done.**

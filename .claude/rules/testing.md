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

## Directory Structure

```
tests/e2e/
├── specs/           # Playwright spec files (*.spec.ts)
├── templates/       # Elementor JSON page templates per widget
├── utils/seed.sh    # DB seeding script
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

A page whose widget settings need IDs that only exist after seeding (term IDs, product IDs) cannot be a static template. Put a placeholder in the template JSON and create the page from a PHP seed file that replaces it, the way `utils/seed-woo-catalog.php` does with `__EAEL_E2E_CAT_APPAREL__`.

## Rule

**Always verify fixes visually on the test site before marking a task done.**

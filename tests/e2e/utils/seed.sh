#!/bin/bash
set -e

PLUGIN_DIR="/var/www/html/wp-content/plugins/essential-addons-for-elementor-lite"
TEMPLATE_DIR="$PLUGIN_DIR/tests/e2e/templates"

echo "==> Activating plugins..."
ELEMENTOR_SLUG=$(wp plugin list --field=name --allow-root | grep elementor | grep -v essential | head -1)
EAEL_SLUG=$(wp plugin list --field=name --allow-root | grep essential-addons | head -1)
[ -n "$ELEMENTOR_SLUG" ] && wp plugin activate "$ELEMENTOR_SLUG" --allow-root 2>/dev/null || true
[ -n "$EAEL_SLUG" ] && wp plugin activate "$EAEL_SLUG" --allow-root 2>/dev/null || true
wp plugin activate woocommerce --allow-root 2>/dev/null || true

# Form plugins for the form-integration specs. Gravity Forms is commercial: it is only
# activated when a local copy is mapped in (e.g. through .wp-env.override.json).
for FORM_PLUGIN in contact-form-7 weforms caldera-forms wpforms-lite fluentform ninja-forms gravityforms; do
    if wp plugin is-installed "$FORM_PLUGIN" --allow-root 2>/dev/null; then
        wp plugin activate "$FORM_PLUGIN" --allow-root >/dev/null 2>&1 || true
    fi
done

echo "==> Setting permalink structure..."
wp rewrite structure '/%postname%/' --allow-root
wp rewrite flush --allow-root

# Create an Elementor page from a JSON template.
# Usage: create_elementor_page "Title" "slug" "template.json"
create_elementor_page() {
    local TITLE="$1" SLUG="$2" TEMPLATE="$3"

    EXISTING=$(wp post list --post_type=page --name="$SLUG" --field=ID --allow-root 2>/dev/null || true)
    [ -n "$EXISTING" ] && wp post delete $EXISTING --force --allow-root

    PAGE_ID=$(wp post create \
        --post_type=page \
        --post_title="$TITLE" \
        --post_status=publish \
        --post_name="$SLUG" \
        --porcelain \
        --allow-root)

    wp post meta update "$PAGE_ID" _elementor_edit_mode builder --allow-root
    wp post meta update "$PAGE_ID" _elementor_template_type wp-page --allow-root
    wp post meta update "$PAGE_ID" _elementor_version "3.25.0" --allow-root
    wp post meta update "$PAGE_ID" _elementor_data "$(cat "$TEMPLATE_DIR/$TEMPLATE")" --allow-root

    echo "    Created: /$SLUG/ (ID: $PAGE_ID)"
}

echo "==> Creating test pages..."
create_elementor_page "Info Box Test" "info-box-test" "info-box.json"
create_elementor_page "Fancy Text Test" "fancy-text-test" "fancy-text.json"
create_elementor_page "Woo Product Grid Test" "woo-product-grid-test" "woo-product-grid.json"
create_elementor_page "Woo Checkout Test" "woo-checkout-test" "woo-checkout.json"
create_elementor_page "Woo Cart Test" "woo-cart-test" "woo-cart.json"
create_elementor_page "Woo Product Compare Test" "woo-product-compare-test" "woo-product-compare.json"
create_elementor_page "Filterable Gallery Video Consent Test" "filterable-gallery-video-consent-test" "filterable-gallery-video-consent.json"

echo "==> Seeding WooCommerce products..."
wp eval-file "$PLUGIN_DIR/tests/e2e/utils/seed-woo.php" --allow-root

echo "==> Seeding the WooCommerce catalog and its test pages..."
wp eval-file "$PLUGIN_DIR/tests/e2e/utils/seed-woo-catalog.php" --allow-root

echo "==> Creating Sticky Video posts..."
wp eval-file "$(dirname "$TEMPLATE_DIR")/utils/seed-sticky-video.php" --allow-root

echo "==> Creating form integration pages..."
wp eval-file "$(dirname "$TEMPLATE_DIR")/utils/seed-forms.php" "$TEMPLATE_DIR" --allow-root

echo "==> Creating Element Cache pages..."
wp eval-file "$(dirname "$TEMPLATE_DIR")/utils/seed-element-cache.php" --allow-root

echo "==> Creating listing-widget output pages..."
wp eval-file "$(dirname "$TEMPLATE_DIR")/utils/seed-listing-shortcode.php" "$TEMPLATE_DIR" --allow-root

echo "==> Flushing Elementor CSS..."
wp elementor flush-css --allow-root 2>/dev/null || true
wp eval-file "$PLUGIN_DIR/tests/e2e/utils/seed-woo-load-more.php" --allow-root
wp eval-file "$PLUGIN_DIR/tests/e2e/utils/seed-load-more-per-page.php" --allow-root

echo "==> Done. http://localhost:8888 | wp-admin: admin / password"
echo "    Pages: /info-box-test/ /woo-product-grid-test/ /woo-checkout-test/ /woo-product-grid-catalog-test/ /woo-product-gallery-catalog-test/ /filterable-gallery-video-consent-test/ /sticky-video-test/ /sticky-video-overlay-test/ /sticky-video-autoplay-test/ /sticky-video-markup-test/ /post-timeline-empty-per-page-test/ /post-grid-empty-per-page-test/ /contact-form-7-test/ /weforms-test/ /caldera-form-test/ /wpforms-test/ /fluent-form-test/ /ninja-form-test/ /fancy-text-test/ (+ /gravity-form-test/ when installed)"

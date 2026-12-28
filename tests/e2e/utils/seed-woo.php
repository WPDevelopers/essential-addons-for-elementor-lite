<?php
/**
 * Seeds the WooCommerce products the E2E specs rely on.
 *
 * Run with: wp eval-file tests/e2e/utils/seed-woo.php
 * Safe to run repeatedly: products are looked up by SKU first.
 */

if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
	echo "    WooCommerce is not active, skipping product seed.\n";
	return;
}

// Guest checkout on, coming-soon mode off, so logged-out requests reach the store.
update_option( 'woocommerce_enable_guest_checkout', 'yes' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );

if ( ! wc_get_product_id_by_sku( 'eael-e2e-simple' ) ) {
	$simple = new WC_Product_Simple();
	$simple->set_name( 'EA E2E Simple Product' );
	$simple->set_sku( 'eael-e2e-simple' );
	$simple->set_regular_price( '10' );
	$simple->set_status( 'publish' );
	$simple->save();
	echo '    Created simple product (ID: ' . $simple->get_id() . ")\n";
}

if ( ! wc_get_product_id_by_sku( 'eael-e2e-variable' ) ) {
	$size = new WC_Product_Attribute();
	$size->set_name( 'Size' );
	$size->set_options( array( 'Small', 'Large' ) );
	$size->set_visible( true );
	$size->set_variation( true );

	$color = new WC_Product_Attribute();
	$color->set_name( 'Color' );
	$color->set_options( array( 'Red', 'Blue' ) );
	$color->set_visible( true );
	$color->set_variation( true );

	// Shown on the product page only: never part of a variation.
	$material = new WC_Product_Attribute();
	$material->set_name( 'Material' );
	$material->set_options( array( 'Cotton' ) );
	$material->set_visible( true );
	$material->set_variation( false );

	$variable = new WC_Product_Variable();
	$variable->set_name( 'EA E2E Variable Product' );
	$variable->set_sku( 'eael-e2e-variable' );
	$variable->set_status( 'publish' );
	$variable->set_attributes( array( $size, $color, $material ) );
	$variable->save();

	// Size is fixed, Color is left empty ("Any"), so the shopper's choice is posted.
	$variation = new WC_Product_Variation();
	$variation->set_parent_id( $variable->get_id() );
	$variation->set_sku( 'eael-e2e-variation-small' );
	$variation->set_regular_price( '20' );
	$variation->set_attributes( array( 'size' => 'Small' ) );
	$variation->set_status( 'publish' );
	$variation->save();

	WC_Product_Variable::sync( $variable->get_id() );
	echo '    Created variable product (ID: ' . $variable->get_id() . ', variation ID: ' . $variation->get_id() . ")\n";
}

// Sold individually: WooCommerce refuses a second one in the same cart, which gives the
// specs an add-to-cart request that fails for an ordinary, visible product.
if ( ! wc_get_product_id_by_sku( 'eael-e2e-sold-individually' ) ) {
	$sold_individually = new WC_Product_Simple();
	$sold_individually->set_name( 'EA E2E Sold Individually Product' );
	$sold_individually->set_sku( 'eael-e2e-sold-individually' );
	$sold_individually->set_regular_price( '15' );
	$sold_individually->set_sold_individually( true );
	$sold_individually->set_status( 'publish' );
	$sold_individually->save();
	echo '    Created sold-individually product (ID: ' . $sold_individually->get_id() . ")\n";
}

// Password-protected products. The password is EAEL_E2E_PRODUCT_PASSWORD in the specs.
$eael_e2e_product_password = 'eael-e2e-password';

if ( ! wc_get_product_id_by_sku( 'eael-e2e-protected' ) ) {
	$protected = new WC_Product_Simple();
	$protected->set_name( 'EA E2E Protected Product' );
	$protected->set_sku( 'eael-e2e-protected' );
	$protected->set_regular_price( '30' );
	$protected->set_status( 'publish' );
	$protected->set_post_password( $eael_e2e_product_password );
	$protected->save();
	echo '    Created password-protected product (ID: ' . $protected->get_id() . ")\n";
}

if ( ! wc_get_product_id_by_sku( 'eael-e2e-protected-variable' ) ) {
	$protected_size = new WC_Product_Attribute();
	$protected_size->set_name( 'Size' );
	$protected_size->set_options( array( 'Small', 'Large' ) );
	$protected_size->set_visible( true );
	$protected_size->set_variation( true );

	$protected_variable = new WC_Product_Variable();
	$protected_variable->set_name( 'EA E2E Protected Variable Product' );
	$protected_variable->set_sku( 'eael-e2e-protected-variable' );
	$protected_variable->set_status( 'publish' );
	$protected_variable->set_attributes( array( $protected_size ) );
	$protected_variable->set_post_password( $eael_e2e_product_password );
	$protected_variable->save();

	$protected_variation = new WC_Product_Variation();
	$protected_variation->set_parent_id( $protected_variable->get_id() );
	$protected_variation->set_sku( 'eael-e2e-protected-variation-small' );
	$protected_variation->set_regular_price( '40' );
	$protected_variation->set_attributes( array( 'size' => 'Small' ) );
	$protected_variation->set_status( 'publish' );
	$protected_variation->save();

	WC_Product_Variable::sync( $protected_variable->get_id() );
	echo '    Created password-protected variable product (ID: ' . $protected_variable->get_id() . ', variation ID: ' . $protected_variation->get_id() . ")\n";
}

// A published variation whose parent product no longer exists.
if ( ! wc_get_product_id_by_sku( 'eael-e2e-variation-without-parent' ) ) {
	$orphan = new WC_Product_Variation();
	$orphan->set_parent_id( wc_get_product_id_by_sku( 'eael-e2e-variable' ) );
	$orphan->set_sku( 'eael-e2e-variation-without-parent' );
	$orphan->set_regular_price( '30' );
	$orphan->set_status( 'publish' );
	$orphan->save();

	// WooCommerce does not save a variation without a parent, so point it at a missing post.
	global $wpdb;
	$wpdb->update( $wpdb->posts, array( 'post_parent' => 999999999 ), array( 'ID' => $orphan->get_id() ) );
	clean_post_cache( $orphan->get_id() );
	echo '    Created variation without a parent product (ID: ' . $orphan->get_id() . ")\n";
}

// Grouped: one ordinary child and one password-protected child.
if ( ! wc_get_product_id_by_sku( 'eael-e2e-grouped' ) ) {
	$grouped = new WC_Product_Grouped();
	$grouped->set_name( 'EA E2E Grouped Product' );
	$grouped->set_sku( 'eael-e2e-grouped' );
	$grouped->set_status( 'publish' );
	$grouped->set_children(
		array(
			wc_get_product_id_by_sku( 'eael-e2e-simple' ),
			wc_get_product_id_by_sku( 'eael-e2e-protected' ),
		)
	);
	$grouped->save();
	echo '    Created grouped product (ID: ' . $grouped->get_id() . ")\n";
}

// Woo Checkout specs: one simple, shippable product, and two shipping methods in every
// location so the checkout shows shipping choices to switch between.
$slug     = 'e2e-checkout-product';
$existing = get_page_by_path( $slug, OBJECT, 'product' );
$product  = $existing ? wc_get_product( $existing->ID ) : new WC_Product_Simple();

$product->set_name( 'E2E Checkout Product' );
$product->set_slug( $slug );
$product->set_status( 'publish' );
$product->set_regular_price( '10' );
$product->set_virtual( false );
$product->save();

WP_CLI::log( '    Product: ' . $slug . ' (ID: ' . $product->get_id() . ')' );

// Two methods in the "Locations not covered by your other zones" zone.
$zone = new WC_Shipping_Zone( 0 );
if ( count( $zone->get_shipping_methods() ) < 2 ) {
	foreach ( $zone->get_shipping_methods() as $instance_id => $method ) {
		$zone->delete_shipping_method( $instance_id );
	}
	$zone->add_shipping_method( 'flat_rate' );
	$zone->add_shipping_method( 'free_shipping' );
}
WP_CLI::log( '    Shipping methods: ' . count( $zone->get_shipping_methods() ) );

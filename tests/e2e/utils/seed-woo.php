<?php
/**
 * Seed WooCommerce data for the Woo Checkout specs.
 *
 * Run with: wp eval-file seed-woo.php --allow-root
 * Creates (or reuses) one simple, shippable product, lets guests check out, and offers two
 * shipping methods everywhere so the checkout shows shipping choices to switch between.
 */

if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::warning( 'WooCommerce is not active; skipping Woo seed.' );
	return;
}

// New WooCommerce installs start in "coming soon" mode, which hides the shop from guests.
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_enable_guest_checkout', 'yes' );
update_option( 'woocommerce_onboarding_profile', [ 'skipped' => true ] );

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

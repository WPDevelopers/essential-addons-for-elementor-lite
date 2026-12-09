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

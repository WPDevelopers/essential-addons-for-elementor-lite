<?php
/**
 * Seeds the WooCommerce catalog (terms, products, pages) the product listing specs rely on.
 *
 * Run with: wp eval-file tests/e2e/utils/seed-woo-catalog.php
 * Safe to run repeatedly: terms are looked up by slug, products by SKU, pages by slug.
 *
 * Catalog:
 *
 * | Product                  | Category | Tag   | Catalog visibility |
 * |--------------------------|----------|-------|--------------------|
 * | EA E2E Catalog Shirt     | Apparel  |       | visible            |
 * | EA E2E Catalog Hat       | Apparel  |       | visible            |
 * | EA E2E Catalog Scarf     | Apparel  |       | visible            |
 * | EA E2E Catalog Mug       | Homeware | Picks | visible            |
 * | EA E2E Catalog Lamp      | Homeware |       | visible            |
 * | EA E2E Hidden Sample     | Apparel  | Picks | hidden             |
 * | EA E2E Search Only Sample| Apparel  | Picks | search             |
 *
 * The two "Sample" products must never show up in a product listing widget.
 * The Lamp is in neither the Apparel category nor the Picks tag, so it must not
 * show up where a widget is limited to those two.
 */

if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
	echo "    WooCommerce is not active, skipping catalog seed.\n";
	return;
}

// Coming-soon mode off, so logged-out requests reach the store.
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );

/**
 * Returns the ID of a term, creating the term when it does not exist yet.
 */
$eael_e2e_term_id = function ( $name, $slug, $taxonomy ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		return (int) $term->term_id;
	}

	$created = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
	if ( is_wp_error( $created ) ) {
		echo '    Could not create term ' . $slug . ': ' . $created->get_error_message() . "\n";
		exit( 1 );
	}

	return (int) $created['term_id'];
};

$eael_e2e_apparel  = $eael_e2e_term_id( 'EA E2E Apparel', 'eael-e2e-apparel', 'product_cat' );
$eael_e2e_homeware = $eael_e2e_term_id( 'EA E2E Homeware', 'eael-e2e-homeware', 'product_cat' );
$eael_e2e_picks    = $eael_e2e_term_id( 'EA E2E Picks', 'eael-e2e-picks', 'product_tag' );

$eael_e2e_products = array(
	array( 'EA E2E Catalog Shirt', 'eael-e2e-catalog-shirt', '11', array( $eael_e2e_apparel ), array(), 'visible' ),
	array( 'EA E2E Catalog Hat', 'eael-e2e-catalog-hat', '12', array( $eael_e2e_apparel ), array(), 'visible' ),
	array( 'EA E2E Catalog Scarf', 'eael-e2e-catalog-scarf', '13', array( $eael_e2e_apparel ), array(), 'visible' ),
	array( 'EA E2E Catalog Mug', 'eael-e2e-catalog-mug', '14', array( $eael_e2e_homeware ), array( $eael_e2e_picks ), 'visible' ),
	array( 'EA E2E Catalog Lamp', 'eael-e2e-catalog-lamp', '15', array( $eael_e2e_homeware ), array(), 'visible' ),
	array( 'EA E2E Hidden Sample', 'eael-e2e-catalog-hidden', '16', array( $eael_e2e_apparel ), array( $eael_e2e_picks ), 'hidden' ),
	array( 'EA E2E Search Only Sample', 'eael-e2e-catalog-search-only', '17', array( $eael_e2e_apparel ), array( $eael_e2e_picks ), 'search' ),
);

foreach ( $eael_e2e_products as $eael_e2e_row ) {
	list( $eael_e2e_name, $eael_e2e_sku, $eael_e2e_price, $eael_e2e_cats, $eael_e2e_tags, $eael_e2e_visibility ) = $eael_e2e_row;

	$eael_e2e_id      = wc_get_product_id_by_sku( $eael_e2e_sku );
	$eael_e2e_product = $eael_e2e_id ? wc_get_product( $eael_e2e_id ) : new WC_Product_Simple();

	// Set on every run, so a product edited by hand goes back to what the specs expect.
	$eael_e2e_product->set_name( $eael_e2e_name );
	$eael_e2e_product->set_sku( $eael_e2e_sku );
	$eael_e2e_product->set_regular_price( $eael_e2e_price );
	$eael_e2e_product->set_status( 'publish' );
	$eael_e2e_product->set_category_ids( $eael_e2e_cats );
	$eael_e2e_product->set_tag_ids( $eael_e2e_tags );
	$eael_e2e_product->set_catalog_visibility( $eael_e2e_visibility );
	$eael_e2e_product->save();

	echo '    ' . ( $eael_e2e_id ? 'Updated' : 'Created' ) . ' product: ' . $eael_e2e_name . ' (ID: ' . $eael_e2e_product->get_id() . ', ' . $eael_e2e_visibility . ")\n";
}

/**
 * Creates an Elementor page from a JSON template in tests/e2e/templates.
 * Placeholders in the template are replaced first: the term IDs are only known here.
 */
$eael_e2e_create_page = function ( $title, $slug, $template, $replacements ) {
	$path = dirname( __DIR__ ) . '/templates/' . $template;
	$data = file_get_contents( $path );
	if ( false === $data ) {
		echo '    Could not read template ' . $template . "\n";
		exit( 1 );
	}

	$data = strtr( $data, $replacements );
	if ( null === json_decode( $data ) ) {
		echo '    Template ' . $template . " is not valid JSON after replacing placeholders.\n";
		exit( 1 );
	}

	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing ) {
		wp_delete_post( $existing->ID, true );
	}

	$page_id = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_title'  => $title,
			'post_name'   => $slug,
			'post_status' => 'publish',
		)
	);

	update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $page_id, '_elementor_version', '3.25.0' );
	update_post_meta( $page_id, '_elementor_data', wp_slash( $data ) );

	echo '    Created: /' . $slug . '/ (ID: ' . $page_id . ")\n";
};

$eael_e2e_replacements = array(
	'__EAEL_E2E_CAT_APPAREL__' => (string) $eael_e2e_apparel,
	'__EAEL_E2E_TAG_PICKS__'   => (string) $eael_e2e_picks,
);

$eael_e2e_create_page( 'Woo Product Grid Catalog Test', 'woo-product-grid-catalog-test', 'woo-product-grid-catalog.json', $eael_e2e_replacements );
$eael_e2e_create_page( 'Woo Product Gallery Catalog Test', 'woo-product-gallery-catalog-test', 'woo-product-gallery-catalog.json', $eael_e2e_replacements );

// Source = Dynamic. mu-plugins/e2e-dynamic-archive.php prints this page inside a product archive request.
$eael_e2e_create_page( 'Woo Product Grid Dynamic Test', 'woo-product-grid-dynamic-test', 'woo-product-grid-dynamic.json', $eael_e2e_replacements );

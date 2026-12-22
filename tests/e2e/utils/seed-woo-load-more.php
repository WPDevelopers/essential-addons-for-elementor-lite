<?php
/**
 * Seeds what the Load More specs rely on: a product category of its own, two posts, and three pages.
 *
 * Run with: wp eval-file tests/e2e/utils/seed-woo-load-more.php
 * Safe to run repeatedly: terms are looked up by slug, products by SKU, posts and pages by slug.
 *
 * Everything lives in terms of its own ("EA E2E Outlet", "EA E2E Notes"), so other specs
 * and their seeds are not affected.
 *
 * Products, all in the EA E2E Outlet category:
 *
 * | Product                          | Catalog visibility | Featured |
 * |----------------------------------|--------------------|----------|
 * | EA E2E Outlet Bag                | visible            |          |
 * | EA E2E Outlet Belt               | visible            |          |
 * | EA E2E Outlet Boots              | visible            |          |
 * | EA E2E Outlet Cap                | visible            | yes      |
 * | EA E2E Outlet Hidden Sample      | hidden             | yes      |
 * | EA E2E Outlet Search Only Sample | search             |          |
 * | EA E2E Outlet Shop Only Sample   | catalog            |          |
 *
 * "Hidden" and "Search results only" products are outside the catalog: Load More never
 * lists them. "Shop only" products are in the catalog, as in WooCommerce's own shop, but
 * the Essential Addons product widgets leave them out of their own lists.
 */

if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
	echo "    WooCommerce is not active, skipping Load More seed.\n";
	return;
}

echo "==> Seeding the Load More catalog and its test pages...\n";

// Coming-soon mode off, so logged-out requests reach the store.
update_option( 'woocommerce_coming_soon', 'no' );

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

$eael_e2e_outlet = $eael_e2e_term_id( 'EA E2E Outlet', 'eael-e2e-outlet', 'product_cat' );
$eael_e2e_notes  = $eael_e2e_term_id( 'EA E2E Notes', 'eael-e2e-notes', 'category' );

$eael_e2e_products = array(
	array( 'EA E2E Outlet Bag', 'eael-e2e-outlet-bag', '21', 'visible', false ),
	array( 'EA E2E Outlet Belt', 'eael-e2e-outlet-belt', '22', 'visible', false ),
	array( 'EA E2E Outlet Boots', 'eael-e2e-outlet-boots', '23', 'visible', false ),
	array( 'EA E2E Outlet Cap', 'eael-e2e-outlet-cap', '24', 'visible', true ),
	array( 'EA E2E Outlet Hidden Sample', 'eael-e2e-outlet-hidden', '25', 'hidden', true ),
	array( 'EA E2E Outlet Search Only Sample', 'eael-e2e-outlet-search-only', '26', 'search', false ),
	array( 'EA E2E Outlet Shop Only Sample', 'eael-e2e-outlet-shop-only', '27', 'catalog', false ),
);

foreach ( $eael_e2e_products as $eael_e2e_row ) {
	list( $eael_e2e_name, $eael_e2e_sku, $eael_e2e_price, $eael_e2e_visibility, $eael_e2e_featured ) = $eael_e2e_row;

	$eael_e2e_id      = wc_get_product_id_by_sku( $eael_e2e_sku );
	$eael_e2e_product = $eael_e2e_id ? wc_get_product( $eael_e2e_id ) : new WC_Product_Simple();

	// Set on every run, so a product edited by hand goes back to what the specs expect.
	$eael_e2e_product->set_name( $eael_e2e_name );
	$eael_e2e_product->set_sku( $eael_e2e_sku );
	$eael_e2e_product->set_regular_price( $eael_e2e_price );
	$eael_e2e_product->set_status( 'publish' );
	$eael_e2e_product->set_category_ids( array( $eael_e2e_outlet ) );
	$eael_e2e_product->set_catalog_visibility( $eael_e2e_visibility );
	$eael_e2e_product->set_featured( $eael_e2e_featured );
	$eael_e2e_product->save();

	echo '    ' . ( $eael_e2e_id ? 'Updated' : 'Created' ) . ' product: ' . $eael_e2e_name . ' (ID: ' . $eael_e2e_product->get_id() . ', ' . $eael_e2e_visibility . ( $eael_e2e_featured ? ', featured' : '' ) . ")\n";
}

// Two ordinary posts, for the Load More of a widget that does not list products.
foreach ( array( 'EA E2E Note One' => 'eael-e2e-note-one', 'EA E2E Note Two' => 'eael-e2e-note-two' ) as $eael_e2e_title => $eael_e2e_slug ) {
	$eael_e2e_existing = get_page_by_path( $eael_e2e_slug, OBJECT, 'post' );
	if ( $eael_e2e_existing ) {
		wp_delete_post( $eael_e2e_existing->ID, true );
	}

	$eael_e2e_post_id = wp_insert_post(
		array(
			'post_type'     => 'post',
			'post_title'    => $eael_e2e_title,
			'post_name'     => $eael_e2e_slug,
			'post_content'  => 'Seeded for the Load More specs.',
			'post_status'   => 'publish',
			'post_category' => array( $eael_e2e_notes ),
			// A fixed order: Note Two is the newer one and comes first.
			'post_date'     => 'eael-e2e-note-two' === $eael_e2e_slug ? '2026-01-02 10:00:00' : '2026-01-01 10:00:00',
		)
	);

	echo '    Created post: ' . $eael_e2e_title . ' (ID: ' . $eael_e2e_post_id . ")\n";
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
	'__EAEL_E2E_CAT_OUTLET__' => (string) $eael_e2e_outlet,
	'__EAEL_E2E_CAT_NOTES__'  => (string) $eael_e2e_notes,
);

$eael_e2e_create_page( 'Woo Product Gallery Load More Test', 'woo-product-gallery-load-more-test', 'woo-product-gallery-load-more.json', $eael_e2e_replacements );
$eael_e2e_create_page( 'Woo Product Gallery Featured Load More Test', 'woo-product-gallery-featured-load-more-test', 'woo-product-gallery-featured-load-more.json', $eael_e2e_replacements );
$eael_e2e_create_page( 'Post Grid Load More Test', 'post-grid-load-more-test', 'post-grid-load-more.json', $eael_e2e_replacements );
$eael_e2e_create_page( 'Post Timeline Load More Test', 'post-timeline-load-more-test', 'post-timeline-load-more.json', $eael_e2e_replacements );

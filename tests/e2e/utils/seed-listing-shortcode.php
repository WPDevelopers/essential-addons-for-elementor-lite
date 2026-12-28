<?php
/**
 * Seed the listing-widget output test pages.
 *
 * Creates a category, a contributor whose display name holds the probe marker,
 * a published post (title + excerpt with the marker) by that contributor, a
 * WooCommerce product with the marker in its name, and one Elementor page per
 * listing widget. The specs assert the `[eael_e2e_probe]` shortcode from
 * tests/e2e/mu-plugins never runs in any of these widgets' output, while the
 * bracket text still shows as plain text.
 *
 * Usage: wp eval-file seed-listing-shortcode.php <templates-dir>
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tpl_dir = isset( $args[0] ) ? rtrim( $args[0], '/' ) : dirname( __DIR__ ) . '/templates';
$marker  = '[eael_e2e_probe]';

// Category to isolate the seeded post.
$term = term_exists( 'eael-e2e-listing', 'category' );
if ( ! $term ) {
	$term = wp_insert_term( 'EA E2E Listing', 'category', [ 'slug' => 'eael-e2e-listing' ] );
}
$cat_id = (int) ( is_array( $term ) ? $term['term_id'] : $term );

// Contributor whose display name carries the marker.
$login = 'eael_e2e_listing_author';
$user  = get_user_by( 'login', $login );
if ( ! $user ) {
	$uid  = wp_insert_user( [
		'user_login'   => $login,
		'user_pass'    => wp_generate_password(),
		'user_email'   => 'eael_e2e_listing@example.test',
		'role'         => 'contributor',
		'display_name' => 'E2E ' . $marker,
	] );
	$user = get_user_by( 'id', $uid );
} else {
	wp_update_user( [ 'ID' => $user->ID, 'display_name' => 'E2E ' . $marker ] );
}

// Published post by that contributor, marker in title and excerpt.
foreach ( get_posts( [ 'post_type' => 'post', 'title' => 'EA E2E ' . $marker, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] ) as $id ) {
	wp_delete_post( $id, true );
}
$post_id = wp_insert_post( [
	'post_type'    => 'post',
	'post_status'  => 'publish',
	'post_title'   => 'EA E2E ' . $marker,
	'post_excerpt' => 'Intro [' . '[eael_e2e_probe]] end',
	'post_content' => 'Body text.',
	'post_author'  => $user->ID,
	'post_category'=> [ $cat_id ],
] );
echo "    Post: {$post_id} (cat {$cat_id}, author {$user->ID})\n";

// WooCommerce product with the marker in its name.
if ( class_exists( 'WC_Product_Simple' ) ) {
	foreach ( get_posts( [ 'post_type' => 'product', 'title' => 'EA E2E ' . $marker, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] ) as $id ) {
		wp_delete_post( $id, true );
	}
	$product = new WC_Product_Simple();
	$product->set_name( 'EA E2E ' . $marker );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_regular_price( '9' );
	$product->set_short_description( 'Short [' . '[eael_e2e_probe]] desc' );
	$pid = $product->save();
	echo "    Product: {$pid}\n";
}

// Pages from templates.
$pages = [
	'listing-post-grid-test'       => 'listing-post-grid.json',
	'listing-post-timeline-test'   => 'listing-post-timeline.json',
	'listing-content-ticker-test'  => 'listing-content-ticker.json',
	'listing-product-grid-test'    => 'listing-product-grid.json',
];
foreach ( $pages as $slug => $template ) {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing ) {
		wp_delete_post( $existing->ID, true );
	}
	$data = file_get_contents( $tpl_dir . '/' . $template );
	$data = str_replace( '__EAEL_E2E_CAT__', (string) $cat_id, $data );

	$page_id = wp_insert_post( [
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => $slug,
		'post_name'   => $slug,
	] );
	update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $page_id, '_elementor_version', '3.25.0' );
	update_post_meta( $page_id, '_elementor_data', wp_slash( $data ) );
	echo "    Created: /{$slug}/ (ID: {$page_id})\n";
}

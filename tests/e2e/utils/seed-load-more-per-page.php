<?php
/**
 * Posts and pages for specs/load-more-empty-per-page.spec.ts (#1082).
 *
 * Twelve posts in their own category, one day apart, and a Post Timeline and a
 * Post Grid page whose Posts Per Page field is empty. With the site's default of
 * 10 posts per page, Load More must bring the last 2.
 *
 * Run with: wp eval-file tests/e2e/utils/seed-load-more-per-page.php
 */

$eael_e2e_paged_term = term_exists( 'eael-e2e-paged', 'category' );
if ( ! $eael_e2e_paged_term ) {
	$eael_e2e_paged_term = wp_insert_term( 'EA E2E Paged', 'category', array( 'slug' => 'eael-e2e-paged' ) );
}
$eael_e2e_paged = (int) $eael_e2e_paged_term['term_id'];

// The spec counts on the WordPress default of 10 posts per page.
update_option( 'posts_per_page', 10 );

for ( $eael_e2e_i = 1; $eael_e2e_i <= 12; $eael_e2e_i++ ) {
	$eael_e2e_slug     = sprintf( 'eael-e2e-paged-%02d', $eael_e2e_i );
	$eael_e2e_existing = get_page_by_path( $eael_e2e_slug, OBJECT, 'post' );
	if ( $eael_e2e_existing ) {
		wp_delete_post( $eael_e2e_existing->ID, true );
	}

	wp_insert_post(
		array(
			'post_type'     => 'post',
			'post_title'    => sprintf( 'EA E2E Paged %02d', $eael_e2e_i ),
			'post_name'     => $eael_e2e_slug,
			'post_content'  => 'Seeded for the Load More specs.',
			'post_status'   => 'publish',
			'post_category' => array( $eael_e2e_paged ),
			// Paged 01 is the newest, so date DESC lists them 01 to 12.
			'post_date'     => gmdate( 'Y-m-d H:i:s', strtotime( '2025-12-31 10:00:00' ) - $eael_e2e_i * DAY_IN_SECONDS ),
		)
	);
}

echo "    Created 12 posts in EA E2E Paged\n";

$eael_e2e_pages = array(
	'post-timeline-empty-per-page-test' => array( 'Post Timeline Empty Per Page Test', 'post-timeline-empty-per-page.json' ),
	'post-grid-empty-per-page-test'     => array( 'Post Grid Empty Per Page Test', 'post-grid-empty-per-page.json' ),
);

foreach ( $eael_e2e_pages as $eael_e2e_page_slug => list( $eael_e2e_title, $eael_e2e_template ) ) {
	$eael_e2e_data = file_get_contents( dirname( __DIR__ ) . '/templates/' . $eael_e2e_template );
	$eael_e2e_data = str_replace( '__EAEL_E2E_CAT_PAGED__', (string) $eael_e2e_paged, $eael_e2e_data );

	$eael_e2e_existing = get_page_by_path( $eael_e2e_page_slug, OBJECT, 'page' );
	if ( $eael_e2e_existing ) {
		wp_delete_post( $eael_e2e_existing->ID, true );
	}

	$eael_e2e_page_id = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_title'  => $eael_e2e_title,
			'post_name'   => $eael_e2e_page_slug,
			'post_status' => 'publish',
		)
	);

	update_post_meta( $eael_e2e_page_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $eael_e2e_page_id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $eael_e2e_page_id, '_elementor_version', '3.25.0' );
	update_post_meta( $eael_e2e_page_id, '_elementor_data', wp_slash( $eael_e2e_data ) );

	echo '    Created: /' . $eael_e2e_page_slug . '/ (ID: ' . $eael_e2e_page_id . ")\n";
}

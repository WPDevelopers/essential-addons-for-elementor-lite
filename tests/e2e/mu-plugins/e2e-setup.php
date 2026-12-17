<?php
/**
 * MU-Plugin: Suppress Elementor onboarding and analytics during E2E tests.
 * External HTTP requests are blocked via WP_HTTP_BLOCK_EXTERNAL in .wp-env.json.
 *
 * Also hands the specs the nonce of the Woo Add To Cart widget.
 */

// Mark Elementor onboarding as complete.
add_action( 'init', function () {
	if ( get_option( 'elementor_onboarded' ) !== '1' ) {
		update_option( 'elementor_onboarded', 1 );
	}
} );

// Disable Elementor usage tracking.
add_filter( 'elementor/tracker/send_override', '__return_false' );

// The Woo Add To Cart widget prints this nonce with its markup, but it renders only on a
// product template. The API-level specs read it here instead of building such a page.
add_action( 'rest_api_init', function () {
	register_rest_route(
		'eael-e2e/v1',
		'/woo-add-to-cart-nonce',
		[
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function () {
				return [ 'nonce' => wp_create_nonce( 'eael-ajax-add-to-cart' ) ];
			},
		]
	);
} );

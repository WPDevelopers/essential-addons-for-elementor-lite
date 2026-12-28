<?php
/**
 * MU-Plugin: Suppress Elementor onboarding and analytics during E2E tests.
 * External HTTP requests are blocked via WP_HTTP_BLOCK_EXTERNAL in .wp-env.json.
 *
 * Also hands the specs the nonces of the Woo Add To Cart widget and the product compare
 * button, and the IDs of seeded products.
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

	// The nonce the Product Grid prints for its compare button.
	register_rest_route(
		'eael-e2e/v1',
		'/product-compare-nonce',
		[
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function () {
				return [ 'nonce' => wp_create_nonce( 'eael_product_grid' ) ];
			},
		]
	);

	// Product or variation ID by SKU, for seeded posts the Store API does not list.
	register_rest_route(
		'eael-e2e/v1',
		'/product-id',
		[
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $request ) {
				return [ 'id' => (int) wc_get_product_id_by_sku( sanitize_text_field( (string) $request->get_param( 'sku' ) ) ) ];
			},
		]
	);
} );

// Caldera Forms 1.9.7 (no longer maintained) loads its text domain too early. With
// WP_DEBUG on, the notice is printed ahead of every response and breaks its AJAX JSON.
add_filter(
	'doing_it_wrong_trigger_error',
	function ( $trigger, $function_name ) {
		return '_load_textdomain_just_in_time' === $function_name ? false : $trigger;
	},
	10,
	2
);

// Video consent (Filterable Gallery, Sticky Video): a widget with the CSS class
// eael-e2e-video-consent renders as if Complianz were active, so the consent specs run
// without installing it.
add_filter(
	'eael/video-consent',
	function ( $consent, $widget, $settings ) {
		if ( false !== strpos( (string) ( $settings['_css_classes'] ?? '' ), 'eael-e2e-video-consent' ) ) {
			return [ 'required' => true ];
		}
		return $consent;
	},
	10,
	3
);

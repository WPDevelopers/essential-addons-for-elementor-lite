<?php
/**
 * MU-Plugin: Suppress Elementor onboarding and analytics during E2E tests.
 * External HTTP requests are blocked via WP_HTTP_BLOCK_EXTERNAL in .wp-env.json.
 */

// Mark Elementor onboarding as complete.
add_action( 'init', function () {
	if ( get_option( 'elementor_onboarded' ) !== '1' ) {
		update_option( 'elementor_onboarded', 1 );
	}
} );

// Disable Elementor usage tracking.
add_filter( 'elementor/tracker/send_override', '__return_false' );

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

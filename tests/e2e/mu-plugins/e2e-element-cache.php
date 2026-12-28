<?php
/**
 * MU-Plugin: helpers for the Element Cache specs.
 *
 * `[eael_e2e_user]` prints the ID of the current user. The REST routes clear
 * Elementor's cache and describe the copy Elementor stored for a page.
 */

add_shortcode(
	'eael_e2e_user',
	function () {
		return '<span class="eael-e2e-user">user-' . get_current_user_id() . '</span>';
	}
);

add_action( 'rest_api_init', function () {
	register_rest_route(
		'eael-e2e/v1',
		'/element-cache/clear',
		[
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function () {
				\Elementor\Plugin::$instance->files_manager->clear_cache();

				return [ 'cleared' => true ];
			},
		]
	);

	register_rest_route(
		'eael-e2e/v1',
		'/element-cache/(?P<slug>[a-z0-9-]+)',
		[
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( $request ) {
				$page   = get_page_by_path( $request['slug'] );
				$stored = $page ? (string) get_post_meta( $page->ID, '_elementor_element_cache', true ) : '';

				return [
					'stored'       => '' !== $stored,
					'placeholders' => substr_count( $stored, '[elementor-element ' ),
					'post_content' => $page ? $page->post_content : '',
				];
			},
		]
	);
} );

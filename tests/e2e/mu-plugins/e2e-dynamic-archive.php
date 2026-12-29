<?php
/**
 * MU-Plugin: Render the "Dynamic" source Product Grid on a product archive.
 *
 * A widget with Source = Dynamic builds its query from the archive being viewed, so it
 * has to render inside a real archive request. On a site that is done with an Elementor
 * Pro "Products Archive" template; the test site has no Elementor Pro. When an archive
 * or search request sends `eael_e2e_dynamic_archive=1`, the content of the seeded page
 * /woo-product-grid-dynamic-test/ is printed in place of the theme template. The main
 * query of the request is left as WordPress and WooCommerce set it up.
 *
 * Loaded only in the wp-env test site (see `mappings` in .wp-env.json).
 */

add_action(
	'template_redirect',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['eael_e2e_dynamic_archive'] ) || ! ( is_archive() || is_search() ) ) {
			return;
		}

		$page = get_page_by_path( 'woo-product-grid-dynamic-test', OBJECT, 'page' );
		if ( ! $page || ! class_exists( '\Elementor\Plugin' ) ) {
			status_header( 500 );
			echo 'EAEL_E2E_DYNAMIC_ARCHIVE_PAGE_MISSING';
			exit;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $page->ID );
		exit;
	},
	1
);

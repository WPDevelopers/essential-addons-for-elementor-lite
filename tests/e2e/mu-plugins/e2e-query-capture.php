<?php
/**
 * MU-Plugin: When a test request sends `eael_e2e_capture_sql=1`, return the SQL of
 * the last post query in the `X-EAEL-E2E-SQL` response header.
 *
 * Loaded only in the wp-env test site (see `mappings` in .wp-env.json).
 */

add_filter( 'posts_request', function ( $sql ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! empty( $_REQUEST['eael_e2e_capture_sql'] ) && ! headers_sent() ) {
		header( 'X-EAEL-E2E-SQL: ' . base64_encode( $sql ) );
	}

	return $sql;
} );

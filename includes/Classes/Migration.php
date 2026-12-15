<?php

namespace Essential_Addons_Elementor\Classes;

if (!defined('ABSPATH')) {
    exit;
} // Exit if accessed directly

class Migration
{
    use \Essential_Addons_Elementor\Traits\Core;
    use \Essential_Addons_Elementor\Traits\Library;

    /**
     * Plugin activation hook
     *
     * @since 3.0.0
     */
    public function plugin_activation_hook()
    {
        // remove old cache files
        $this->empty_dir(EAEL_ASSET_PATH);

        //check setup wizard condition
        $this->enable_setup_wizard();

        // save default values
        $this->set_default_values();

    }

    /**
     * Plugin deactivation hook
     *
     * @since 3.0.0
     */
    public function plugin_deactivation_hook()
    {
        $this->empty_dir(EAEL_ASSET_PATH);
    }

    /**
     * Plugin upgrade hook
     *
     * @since 3.0.0
     */
	public function plugin_upgrade_hook( $upgrader_object, $options ) {
		if ( isset( $options['action'], $options['type'] ) && $options['action'] === 'update' && $options['type'] === 'plugin' ) {
			if ( ( isset( $options['plugins'] ) &&
			       ( in_array( EAEL_PLUGIN_BASENAME, $options['plugins'] ) ||
			         in_array( 'essential-addons-elementor/essential_adons_elementor.php', $options['plugins'] )
			       )
			     ) || ( isset( $options['plugin'] ) &&
			            in_array( $options['plugin'], [ EAEL_PLUGIN_BASENAME, 'essential-addons-elementor/essential_adons_elementor.php' ] )
			     )
			) {
				// remove old cache files
				$this->empty_dir( EAEL_ASSET_PATH );
			}
		}
	}

	/**
	 * Remove the generated eael-{post_id}.css/js files after a version change.
	 *
	 * Runs on the first request that sees the new version, which may be a
	 * visitor's. On a busy site several requests can see it at once, and the
	 * folder can hold thousands of files, so only one request clears it: the
	 * others skip. The lock is a row inserted with INSERT IGNORE, which only
	 * one request can win; a lock left by a request that died is taken over
	 * after a minute. Also called by Pro on a Pro version change. (#1073)
	 *
	 * @return void
	 */
	public function clear_generated_assets() {
		global $wpdb;

		if ( ! defined( 'EAEL_ASSET_PATH' ) ) {
			return;
		}

		$lock = 'eael_clear_generated_assets_lock';
		$now  = time();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic lock; the options API cannot tell which request inserted the row.
		$locked = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $lock, $now ) );

		if ( ! $locked ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read the lock as stored, not from the object cache.
			$since = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $lock ) );

			if ( $since > $now - MINUTE_IN_SECONDS ) {
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- take over a stale lock only if no other request did.
			$locked = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $now, $lock, $since ) );

			if ( ! $locked ) {
				return;
			}
		}

		$this->empty_dir( EAEL_ASSET_PATH );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- release the lock row inserted above.
		$wpdb->delete( $wpdb->options, [ 'option_name' => $lock ] );
	}

    /**
     * Plugin migrator
     *
     * @since 3.0.0
     */
	public function migrator() {
		// set current version to db
		if ( get_option( 'eael_version' ) != EAEL_PLUGIN_VERSION ) {
			// update plugin version
			update_option( 'eael_version', EAEL_PLUGIN_VERSION );

			// The generated eael-{post_id}.css/js files hold the old version's
			// widget code. plugin_upgrade_hook() removes them, but it runs only
			// for updates made through the WordPress upgrader: not for FTP,
			// git or Composer deploys. Old code next to the new page markup
			// breaks, e.g. scripts that read localize.nonce, which logged-out
			// pages no longer carry. (#1073)
			$this->clear_generated_assets();
		}

		add_action( 'eael_after_clear_cache_files', [ $this, 'reduce_options_data' ] );

		add_action( 'eael_cleanup_lr_form_messages', [ $this, 'cleanup_lr_form_messages' ] );
		if ( ! get_option( 'eael_lr_form_messages_cleaned' ) && ! wp_next_scheduled( 'eael_cleanup_lr_form_messages' ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'eael_cleanup_lr_form_messages' );
		}
	}

	/**
	 * One-time removal of Login | Register lost / reset password message options.
	 *
	 * These only hold one-time form messages, so deleting them all is safe; at
	 * worst a visitor misses a pending notice. Runs in batches over WP-Cron and
	 * stops for good once nothing is left.
	 */
	public function cleanup_lr_form_messages() {
		global $wpdb;

		$prefixes = [
			'eael_show_reset_password_on_form_submit_',
			'eael_resetpassword_error_',
			'eael_resetpassword_success_',
			'eael_lostpassword_error_',
			'eael_lostpassword_success_',
		];
		$where    = [];
		foreach ( $prefixes as $prefix ) {
			$where[] = $wpdb->prepare( 'option_name LIKE %s', $wpdb->esc_like( $prefix ) . '%' );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Each LIKE clause is prepared above.
		$names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE " . implode( ' OR ', $where ) . ' LIMIT 5000' );

		if ( empty( $names ) ) {
			update_option( 'eael_lr_form_messages_cleaned', 1 );
			return;
		}

		$placeholders = implode( ',', array_fill( 0, count( $names ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name IN ($placeholders)", $names ) );

		foreach ( $names as $name ) {
			wp_cache_delete( $name, 'options' );
		}

		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'eael_cleanup_lr_form_messages' );
	}


	public function reduce_options_data() {
		$status = get_transient( 'eael_reduce_op_table_data' );
		if ( $status ) {
			return false;
		}

		global $wpdb;
		$sql           = "from {$wpdb->options} as options_tb 
                inner join (SELECT option_id FROM {$wpdb->options} 
                WHERE ((option_name like '%\_eael_elements' and LENGTH(option_name) = 23 ) 
                           or (option_name like '%\_eael_custom_js' and LENGTH(option_name) = 24)
                           or (option_name like '%\_eael_updated_at' and LENGTH(option_name) = 25)
                           or (option_name = 'eael_reduce_op_table_data')
                           or (option_name = 'eael_remove_old_cache')
                           or (option_name = 'eael_editor_updated_at')
                           or (option_name = 'eael_gb_eb_popup_hide')
                           or (option_name like 'eael_login_error_%'))
                  ) AS options_tb2 
                    ON options_tb2.option_id = options_tb.option_id";
		$selection_sql = "select count(options_tb.option_id) as total " . $sql;

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $wpdb->get_var( $selection_sql );
		if ( $results > 0 ) {
			$deletiation_sql = "delete options_tb " . $sql;

      // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query( $deletiation_sql );
		}

		set_transient( 'eael_reduce_op_table_data', 1, DAY_IN_SECONDS );
		wp_clear_scheduled_hook( 'eael_remove_unused_options_data' );
	}
}
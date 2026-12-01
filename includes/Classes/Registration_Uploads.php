<?php

namespace Essential_Addons_Elementor\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

/**
 * Files uploaded through the image profile fields of the Login | Register Form.
 *
 * They are kept as private attachments under random file names, in a folder
 * whose name is a per-site secret, so their web address cannot be guessed on
 * any web server (.htaccess is an extra layer for Apache only). Their real
 * address and path are never shown: REST, the media library and the attachment
 * itself only give the handler URL, and the files are served only to users who
 * may edit the user who uploaded them (site admins, and that user).
 *
 * @since 6.8.11
 */
class Registration_Uploads {

	/** Start of the folder name inside the uploads directory. A random part follows. */
	const DIR = 'eael-lr-private';

	/** Option that holds this site's folder name. */
	const DIR_OPTION = 'eael_lr_private_dir';

	/** Post meta that marks an attachment as a registration upload. */
	const FLAG = '_eael_lr_private_upload';

	/** admin-ajax action that serves the files. */
	const ACTION = 'eael_lr_private_upload';

	/** Option set once existing uploads have been moved. */
	const MIGRATED = 'eael_lr_private_uploads_migrated';

	/** Cron hook that moves existing uploads in batches. */
	const CRON = 'eael_lr_migrate_private_uploads';

	/** Attachments moved per cron run. */
	const BATCH = 20;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'wp_get_attachment_url', [ __CLASS__, 'filter_attachment_url' ], 10, 2 );
		add_filter( 'image_downsize', [ __CLASS__, 'filter_image_downsize' ], 10, 3 );
		add_filter( 'wp_calculate_image_srcset', [ __CLASS__, 'filter_image_srcset' ], 10, 5 );
		add_filter( 'rest_attachment_query', [ __CLASS__, 'exclude_from_query' ] );
		add_filter( 'ajax_query_attachments_args', [ __CLASS__, 'exclude_from_query' ] );
		add_action( 'pre_get_posts', [ __CLASS__, 'exclude_from_media_list' ] );
		add_filter( 'map_meta_cap', [ __CLASS__, 'restrict_caps' ], 10, 4 );
		add_filter( 'rest_prepare_attachment', [ __CLASS__, 'filter_rest_response' ], 10, 2 );
		add_filter( 'wp_prepare_attachment_for_js', [ __CLASS__, 'filter_attachment_for_js' ], 10, 2 );
		add_action( 'wp_ajax_' . self::ACTION, [ __CLASS__, 'serve' ] );

		add_action( self::CRON, [ __CLASS__, 'migrate_batch' ] );
		if ( ! get_option( self::MIGRATED ) && ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON );
		}
	}

	/**
	 * Save one uploaded file from $_FILES as a private registration upload.
	 *
	 * @param string $file_key Key in $_FILES.
	 * @param int    $user_id  The user it belongs to.
	 * @param array  $mimes    Allowed MIME types.
	 *
	 * @return int|\WP_Error Attachment ID.
	 */
	public static function handle_upload( $file_key, $user_id, $mimes ) {
		if ( ! self::protect_directory() ) {
			return new \WP_Error( 'eael_lr_upload_dir', __( 'Sorry, this file could not be uploaded. Please try again.', 'essential-addons-for-elementor-lite' ) );
		}

		add_filter( 'upload_dir', [ __CLASS__, 'filter_upload_dir' ] );
		add_filter( 'wp_handle_upload_prefilter', [ __CLASS__, 'randomize_file_name' ] );

		$attachment_id = media_handle_upload(
			$file_key,
			0,
			[
				'post_author'  => $user_id,
				'post_title'   => __( 'Registration upload', 'essential-addons-for-elementor-lite' ),
				'post_content' => '',
				'post_excerpt' => '',
				'post_status'  => 'private',
			],
			[
				'test_form' => false,
				'mimes'     => $mimes,
			]
		);

		remove_filter( 'upload_dir', [ __CLASS__, 'filter_upload_dir' ] );
		remove_filter( 'wp_handle_upload_prefilter', [ __CLASS__, 'randomize_file_name' ] );

		if ( ! is_wp_error( $attachment_id ) ) {
			update_post_meta( $attachment_id, self::FLAG, 1 );
			self::hide_guid( $attachment_id );
		}

		return $attachment_id;
	}

	/**
	 * Point uploads at the private folder while a registration upload is saved.
	 *
	 * @param array $dirs Upload directory data.
	 *
	 * @return array
	 */
	public static function filter_upload_dir( $dirs ) {
		$dirs['subdir'] = '/' . self::dir_name();
		$dirs['path']   = $dirs['basedir'] . $dirs['subdir'];
		$dirs['url']    = $dirs['baseurl'] . $dirs['subdir'];

		return $dirs;
	}

	/**
	 * Replace the uploaded file's name with a random one, keeping the extension.
	 *
	 * @param array $file One entry of $_FILES.
	 *
	 * @return array
	 */
	public static function randomize_file_name( $file ) {
		$extension    = strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) );
		$file['name'] = wp_generate_password( 32, false ) . ( $extension ? '.' . $extension : '' );

		return $file;
	}

	/**
	 * This site's private folder name: a fixed prefix and a random part, created once.
	 *
	 * @return string
	 */
	public static function dir_name() {
		$name = get_option( self::DIR_OPTION );
		if ( ! is_string( $name ) || ! preg_match( '/^' . self::DIR . '-[a-z0-9]{32}$/', $name ) ) {
			$name = self::DIR . '-' . strtolower( wp_generate_password( 32, false ) );
			update_option( self::DIR_OPTION, $name, false );
		}

		return $name;
	}

	/**
	 * Create the private folder with files that block listing and direct access.
	 *
	 * Protection does not depend on these files: the folder name is a per-site
	 * secret and the file names are random, so the files cannot be found on any
	 * web server. The .htaccess file is an extra layer on Apache, and index.php
	 * stops folder listing where it is enabled.
	 *
	 * @return string|false Folder path, or false if it could not be created.
	 */
	public static function protect_directory() {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) ) {
			return false;
		}

		$dir = trailingslashit( $uploads['basedir'] ) . self::dir_name();
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		$files = [
			'.htaccess' => "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\n",
			'index.php' => "<?php\n// Silence is golden.\n",
		];
		foreach ( $files as $name => $contents ) {
			if ( ! file_exists( $dir . '/' . $name ) ) {
				file_put_contents( $dir . '/' . $name, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
		}

		return $dir;
	}

	/**
	 * Whether an attachment is a registration upload.
	 *
	 * @param int $attachment_id Attachment ID.
	 *
	 * @return bool
	 */
	public static function is_private_upload( $attachment_id ) {
		return (bool) get_post_meta( (int) $attachment_id, self::FLAG, true );
	}

	/**
	 * URL that serves a registration upload to users allowed to see it.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $size          Image size name, or '' for the full file.
	 *
	 * @return string
	 */
	public static function file_url( $attachment_id, $size = '' ) {
		$args = [
			'action' => self::ACTION,
			'id'     => (int) $attachment_id,
		];
		if ( $size ) {
			$args['size'] = $size;
		}

		return add_query_arg( $args, admin_url( 'admin-ajax.php' ) );
	}

	/**
	 * @param string $url           Attachment URL.
	 * @param int    $attachment_id Attachment ID.
	 *
	 * @return string
	 */
	public static function filter_attachment_url( $url, $attachment_id ) {
		return self::is_private_upload( $attachment_id ) ? self::file_url( $attachment_id ) : $url;
	}

	/**
	 * Give registration uploads served URLs for every image size.
	 *
	 * @param array|false  $downsize      Short-circuit value.
	 * @param int          $attachment_id Attachment ID.
	 * @param string|int[] $size          Requested size.
	 *
	 * @return array|false
	 */
	public static function filter_image_downsize( $downsize, $attachment_id, $size ) {
		if ( ! self::is_private_upload( $attachment_id ) ) {
			return $downsize;
		}

		$meta = wp_get_attachment_metadata( $attachment_id );
		if ( is_string( $size ) && 'full' !== $size && ! empty( $meta['sizes'][ $size ]['file'] ) ) {
			return [ self::file_url( $attachment_id, $size ), (int) $meta['sizes'][ $size ]['width'], (int) $meta['sizes'][ $size ]['height'], true ];
		}

		return [ self::file_url( $attachment_id ), (int) ( $meta['width'] ?? 0 ), (int) ( $meta['height'] ?? 0 ), false ];
	}

	/**
	 * No srcset for registration uploads: their files are not public URLs.
	 *
	 * @param array|false $sources       Srcset sources.
	 * @param array       $size_array    Width and height.
	 * @param string      $image_src     Image URL.
	 * @param array       $image_meta    Image metadata.
	 * @param int         $attachment_id Attachment ID.
	 *
	 * @return array|false
	 */
	public static function filter_image_srcset( $sources, $size_array, $image_src, $image_meta, $attachment_id ) {
		return self::is_private_upload( $attachment_id ) ? false : $sources;
	}

	/**
	 * Leave registration uploads out of the REST media endpoint and the media library.
	 *
	 * @param array $args Query arguments.
	 *
	 * @return array
	 */
	public static function exclude_from_query( $args ) {
		$meta_query   = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : []; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		$meta_query[] = [
			'key'     => self::FLAG,
			'compare' => 'NOT EXISTS',
		];
		$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		return $args;
	}

	/**
	 * Leave registration uploads out of the media library list view.
	 *
	 * @param \WP_Query $query Query.
	 */
	public static function exclude_from_media_list( $query ) {
		global $pagenow;

		if ( ! is_admin() || ! $query->is_main_query() || 'upload.php' !== $pagenow ) {
			return;
		}

		$query->set( 'meta_query', self::exclude_from_query( [ 'meta_query' => $query->get( 'meta_query' ) ] )['meta_query'] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}

	/**
	 * Only users who may edit the uploader can read, edit or delete a registration
	 * upload, whatever their role allows for other attachments.
	 *
	 * @param string[] $caps    Primitive capabilities required.
	 * @param string   $cap     Capability being checked.
	 * @param int      $user_id User ID.
	 * @param array    $args    Context; the first item is the post ID.
	 *
	 * @return string[]
	 */
	public static function restrict_caps( $caps, $cap, $user_id, $args ) {
		static $checking = false;

		if ( $checking || empty( $args[0] ) || ! in_array( $cap, [ 'read_post', 'edit_post', 'delete_post' ], true ) ) {
			return $caps;
		}

		$post = get_post( (int) $args[0] );
		if ( ! $post || 'attachment' !== $post->post_type || ! self::is_private_upload( $post->ID ) ) {
			return $caps;
		}

		$checking = true;
		$allowed  = user_can( $user_id, 'edit_user', (int) $post->post_author );
		$checking = false;

		return $allowed ? $caps : [ 'do_not_allow' ];
	}

	/**
	 * Replace the real file address and path in REST responses with the handler URL.
	 *
	 * @param \WP_REST_Response $response Response.
	 * @param \WP_Post          $post     Attachment.
	 *
	 * @return \WP_REST_Response
	 */
	public static function filter_rest_response( $response, $post ) {
		if ( ! self::is_private_upload( $post->ID ) ) {
			return $response;
		}

		$data = $response->get_data();
		$url  = self::file_url( $post->ID );

		if ( isset( $data['guid'] ) ) {
			$data['guid'] = is_array( $data['guid'] ) ? array_map( function () use ( $url ) {
				return $url;
			}, $data['guid'] ) : $url;
		}
		foreach ( [ 'source_url', 'link' ] as $key ) {
			if ( isset( $data[ $key ] ) ) {
				$data[ $key ] = $url;
			}
		}
		if ( isset( $data['media_details'] ) && is_array( $data['media_details'] ) ) {
			unset( $data['media_details']['file'], $data['media_details']['original_image'] );
			foreach ( (array) ( $data['media_details']['sizes'] ?? [] ) as $size => $details ) {
				$data['media_details']['sizes'][ $size ]['file']       = '';
				$data['media_details']['sizes'][ $size ]['source_url'] = 'full' === $size ? $url : self::file_url( $post->ID, $size );
			}
		}
		if ( isset( $data['filename'] ) ) {
			$data['filename'] = sanitize_file_name( __( 'Registration upload', 'essential-addons-for-elementor-lite' ) );
		}
		unset( $data['missing_image_sizes'] );

		$response->set_data( $data );

		return $response;
	}

	/**
	 * Replace the real file name and address in media library data.
	 *
	 * @param array    $response Attachment data for JS.
	 * @param \WP_Post $post     Attachment.
	 *
	 * @return array
	 */
	public static function filter_attachment_for_js( $response, $post ) {
		if ( ! self::is_private_upload( $post->ID ) ) {
			return $response;
		}

		$url                  = self::file_url( $post->ID );
		$response['url']      = $url;
		$response['link']     = $url;
		$response['filename'] = sanitize_file_name( __( 'Registration upload', 'essential-addons-for-elementor-lite' ) );
		unset( $response['originalImageURL'], $response['originalImageName'] );

		return $response;
	}

	/**
	 * Store the handler URL as the attachment's guid, which otherwise holds the real address.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	public static function hide_guid( $attachment_id ) {
		global $wpdb;

		$wpdb->update( $wpdb->posts, [ 'guid' => self::file_url( $attachment_id ) ], [ 'ID' => $attachment_id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		clean_post_cache( $attachment_id );
	}

	/**
	 * Serve a registration upload to a user who may edit its owner.
	 */
	public static function serve() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only; access is decided by the capability check below.
		$attachment_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$size          = isset( $_GET['size'] ) ? sanitize_key( wp_unslash( $_GET['size'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$attachment = $attachment_id ? get_post( $attachment_id ) : null;
		if ( ! $attachment || 'attachment' !== $attachment->post_type || ! self::is_private_upload( $attachment_id )
			|| ! current_user_can( 'edit_user', (int) $attachment->post_author ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to view this file.', 'essential-addons-for-elementor-lite' ), '', [ 'response' => 403 ] );
		}

		$file = get_attached_file( $attachment_id );
		if ( $file && $size ) {
			$meta = wp_get_attachment_metadata( $attachment_id );
			if ( ! empty( $meta['sizes'][ $size ]['file'] ) ) {
				$file = path_join( dirname( $file ), $meta['sizes'][ $size ]['file'] );
			}
		}

		$uploads = wp_upload_dir( null, false );
		$base    = realpath( $uploads['basedir'] );
		$real    = $file ? realpath( $file ) : false;
		if ( ! $base || ! $real || 0 !== strpos( $real, $base . DIRECTORY_SEPARATOR ) || ! is_file( $real ) ) {
			wp_die( esc_html__( 'File not found.', 'essential-addons-for-elementor-lite' ), '', [ 'response' => 404 ] );
		}

		$type = wp_check_filetype( $real );
		$mime = ! empty( $type['type'] ) && 0 === strpos( $type['type'], 'image/' ) ? $type['type'] : 'application/octet-stream';

		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'Content-Length: ' . filesize( $real ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'; sandbox" );
		header( 'Content-Disposition: ' . ( 'application/octet-stream' === $mime ? 'attachment' : 'inline' ) . '; filename="' . basename( $real ) . '"' );
		readfile( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	/**
	 * Move a batch of existing registration uploads into the private folder.
	 *
	 * Only attachments that an image profile field of a user points to, that the
	 * same user uploaded and that are not attached to a post are moved.
	 */
	public static function migrate_batch() {
		global $wpdb;

		$keys = [];
		if ( class_exists( Bootstrap::class ) ) {
			foreach ( array_keys( Bootstrap::instance()->get_eael_custom_profile_fields( 'image' ) ) as $field_key ) {
				$keys[] = 'eael_custom_profile_field_' . $field_key;
			}
		}

		if ( empty( $keys ) ) {
			update_option( self::MIGRATED, 1 );
			return;
		}

		$placeholders = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Placeholders built above.
		$ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT DISTINCT p.ID FROM {$wpdb->usermeta} um
			INNER JOIN {$wpdb->posts} p ON p.ID = CAST( um.meta_value AS UNSIGNED ) AND p.post_type = 'attachment' AND p.post_author = um.user_id AND p.post_parent = 0
			LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = %s
			WHERE um.meta_key IN ($placeholders) AND um.meta_value REGEXP '^[0-9]+$' AND pm.meta_id IS NULL
			LIMIT %d",
			array_merge( [ self::FLAG ], $keys, [ self::BATCH ] )
		) );

		foreach ( $ids as $attachment_id ) {
			self::protect_existing_attachment( (int) $attachment_id );
		}

		if ( count( $ids ) < self::BATCH ) {
			update_option( self::MIGRATED, 1 );
		} elseif ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON );
		}
	}

	/**
	 * Move an existing attachment's files into the private folder under a random
	 * name, make it private and mark it as a registration upload.
	 *
	 * If the files cannot be moved the attachment is still made private and
	 * marked, so it leaves media listings and is served through the handler.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	public static function protect_existing_attachment( $attachment_id ) {
		$file = get_attached_file( $attachment_id );
		$dir  = self::protect_directory();

		if ( $dir && $file && is_file( $file ) && dirname( $file ) !== $dir ) {
			$old_dir   = dirname( $file );
			$base_name = wp_generate_password( 32, false );
			$extension = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
			$new_file  = $dir . '/' . $base_name . ( $extension ? '.' . $extension : '' );

			if ( @rename( $file, $new_file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename
				$meta = wp_get_attachment_metadata( $attachment_id );

				if ( is_array( $meta ) ) {
					foreach ( (array) ( $meta['sizes'] ?? [] ) as $size => $data ) {
						$source = $old_dir . '/' . $data['file'];
						$target = $base_name . '-' . (int) $data['width'] . 'x' . (int) $data['height'] . '.' . strtolower( pathinfo( $data['file'], PATHINFO_EXTENSION ) );
						if ( is_file( $source ) && @rename( $source, $dir . '/' . $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename
							$meta['sizes'][ $size ]['file'] = $target;
						} else {
							unset( $meta['sizes'][ $size ] );
						}
					}

					if ( ! empty( $meta['original_image'] ) ) {
						$source = $old_dir . '/' . $meta['original_image'];
						$target = $base_name . '-original.' . strtolower( pathinfo( $meta['original_image'], PATHINFO_EXTENSION ) );
						if ( is_file( $source ) && @rename( $source, $dir . '/' . $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename
							$meta['original_image'] = $target;
						} else {
							unset( $meta['original_image'] );
						}
					}

					$meta['file'] = self::dir_name() . '/' . basename( $new_file );
					wp_update_attachment_metadata( $attachment_id, $meta );
				}

				update_attached_file( $attachment_id, $new_file );
			}
		}

		wp_update_post(
			[
				'ID'          => $attachment_id,
				'post_status' => 'private',
			]
		);
		update_post_meta( $attachment_id, self::FLAG, 1 );
		self::hide_guid( $attachment_id );
	}
}

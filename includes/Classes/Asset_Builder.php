<?php

namespace Essential_Addons_Elementor\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly
use Elementor\Plugin;
use Essential_Addons_Elementor\Classes\Elements_Manager;
use Essential_Addons_Elementor\Traits\Library;

class Asset_Builder {

	/**
	 * @theTraitAnnotation Library
	 */
	use Library;

	/**
	 * Post ID
	 * @var int
	 */
	protected $post_id;

	/**
	 * @var string
	 */
	protected $custom_js = '';

	/**
	 * How many bytes of $custom_js have already been handed to the eael-general
	 * handle by enqueue_inline_js(); the rest is printed the legacy way.
	 *
	 * @var int
	 */
	protected $inline_js_offset = 0;

	/**
	 * @var string
	 */
	protected $css_strings = '';

	/**
	 * @var \Essential_Addons_Elementor\Classes\Elements_Manager
	 */
	protected $elements_manager;

	/**
	 * @var false|mixed|string|void
	 */
	protected $css_print_method = '';

	/**
	 * @var false|mixed|string|void
	 */
	protected $js_print_method = '';

	/**
	 * @var array
	 */
	protected $registered_elements;

	/**
	 * @var array
	 */
	protected $registered_extensions;

	/**
	 * @var object
	 */
	protected $localize_objects;

	/**
	 * @var int|int[]|mixed|string[]
	 */
	protected $custom_js_enable;

	/**
	 * @var bool
	 */
	protected $main_page;

	/**
	 * Script handles that already carry the imagesLoaded jQuery bridge.
	 * @var array
	 */
	protected $imagesloaded_bridged = [];

	/**
	 * construct
	 *
	 * @param array $registered_elements
	 * @param array $registered_extensions
	 */
	public function __construct( $registered_elements, $registered_extensions ) {

		$this->registered_elements                = $registered_elements;
		$this->registered_extensions              = $registered_extensions;
		$this->elements_manager                   = new Elements_Manager( $this->registered_elements, $this->registered_extensions );
		$this->elements_manager->css_print_method = $this->css_print_method = get_option( 'elementor_css_print_method' );
		$this->elements_manager->js_print_method  = $this->js_print_method = get_option( 'eael_js_print_method' );

		$this->init_hook();

		$this->custom_js_enable = $this->get_settings( 'custom-js' );

	}

	/**
	 * init_hook
	 * Load Hook
	 */
	protected function init_hook() {
		add_action( 'wp_footer', [ $this, 'enqueue_inline_js' ], 9 );
		add_action( 'wp_footer', [ $this, 'add_inline_js' ], 100 );
		add_action( 'wp_footer', [ $this, 'add_inline_css' ], 15 );
		add_action( 'after_delete_post', [ $this, 'delete_cache_data' ] );

		add_action( 'wp_enqueue_scripts', [ $this, 'frontend_asset_load' ], 100 );
		add_action( 'elementor/frontend/before_enqueue_styles', [ $this, 'ea_before_enqueue_styles' ] );
		add_action( 'elementor/theme/register_locations', [ $this, 'load_asset_per_location' ], 20 );
		add_filter( 'elementor/files/file_name', [ $this, 'load_asset_per_file' ] );
	}

	/**
	 * frontend_asset_load
	 * Load asset as per condition
	 * @return false|void
	 */
	public function frontend_asset_load() {
		// The Customizer fires wp_enqueue_scripts from wp_die() during setup_theme
		// (e.g. a logged-out request with a non-existent changeset UUID) — long before
		// elementor/init runs, so Plugin::$instance->breakpoints / editor / preview are
		// still null and the calls below fatal on PHP 8. There are no Elementor elements
		// to enqueue assets for at that point anyway, so bail out. (#970)
		if ( ! did_action( 'elementor/init' ) ) {
			return;
		}

		$handle        = 'eael-general';
		$this->post_id = get_the_ID();

		$this->elements_manager->get_element_list( $this->post_id );
		$this->load_commnon_asset();
		$this->register_script();

		if ( ! $this->is_edit() ) {
			wp_enqueue_script( 'eael-general' );
			wp_enqueue_style( 'eael-general' );
			$this->load_custom_js( $this->post_id );
		} else {
			$elements = $this->get_settings();

			if ( empty( $elements ) ) {
				return false;
			}

			if ( $this->js_print_method == 'internal' ) {
				wp_enqueue_script( 'eael-general' );
			}

			if ( $this->css_print_method == 'internal' ) {
				wp_enqueue_style( 'eael-general' );
			}

			do_action( 'eael/before_enqueue_styles', $elements );
			do_action( 'eael/before_enqueue_scripts', $elements );

			$this->enqueue_asset( null, $elements, 'edit' );
			$this->load_custom_js( $this->post_id );
		}

		wp_localize_script( $handle, 'localize', $this->localize_objects );
	}

	/**
	 * ea_before_enqueue_styles
	 * @return false|void
	 */
	public function ea_before_enqueue_styles() {

		if ( $this->is_edit() ) {
			return false;
		}

		$this->post_id = get_the_ID();
		$this->set_main_page( $this->post_id );
		$this->elements_manager->get_element_list( $this->post_id );
		$elements = get_post_meta( $this->post_id, '_eael_widget_elements', true );

		if ( ! empty( $elements ) ) {
			$this->enqueue_asset( $this->post_id, $elements );
		}

		if ( ! $this->main_page ) {
			$this->load_custom_js( $this->post_id );
		}
	}

	/**
	 * load_asset_per_location
	 *
	 * @param $instance
	 *
	 * @return false|void
	 */
	public function load_asset_per_location( $instance ) {

		if ( is_admin() || ! ( class_exists( 'ElementorPro\Modules\ThemeBuilder\Module' ) ) ) {
			return false;
		}

		$locations = $instance->get_locations();

		foreach ( $locations as $location => $settings ) {

			$documents_module = \ElementorPro\Modules\ThemeBuilder\Module::instance();
			
			if( method_exists( $documents_module, 'get_locations_manager' ) && method_exists( $documents_module->get_locations_manager(), 'get_documents_for_location' ) ){
				$documents = $documents_module->get_locations_manager()->get_documents_for_location( $location );
			} else {
				$documents = $documents_module->get_conditions_manager()->get_documents_for_location( $location );
			}

			foreach ( $documents as $document ) {
				if ( ! is_object( $document ) ) {
					continue;
				}
				
				$post_id = $document->get_post()->ID;

				$this->post_id = $post_id;
				$this->set_main_page( $this->post_id );
				$this->elements_manager->get_element_list( $this->post_id );
				$elements = get_post_meta( $this->post_id, '_eael_widget_elements', true );

				if ( ! empty( $elements ) ) {
					do_action( 'eael/before_enqueue_styles', $elements );
					do_action( 'eael/before_enqueue_scripts', $elements );
					$this->enqueue_asset( $this->post_id, $elements );
				}

				if ( ! $this->main_page ) {
					$this->load_custom_js( $this->post_id );
				}
			}
		}
	}

	/**
	 * load_asset_per_file
	 * @param $file_name
	 *
	 * @return mixed
	 */
	public function load_asset_per_file( $file_name ) {

		if( empty( $file_name ) ){
			return $file_name;
		}

		$post_id  = preg_replace( '/[^0-9]/', '', $file_name );

		if ( $post_id < 1 ) {
			return $file_name;
		}

		$this->post_id = $post_id;
		$type = get_post_meta( $this->post_id, '_elementor_template_type', true );
		$template_list = ['popup'];

		$this->set_main_page( $this->post_id );
		$this->elements_manager->get_element_list( $this->post_id );
		$elements = get_post_meta( $this->post_id, '_eael_widget_elements', true );

		if ( ! empty( $elements ) ) {
			do_action( 'eael/before_enqueue_styles', $elements );
			do_action( 'eael/before_enqueue_scripts', $elements );
			$this->enqueue_asset( $this->post_id, $elements );
		}

		if ( ! $this->main_page ) {
			$this->load_custom_js( $this->post_id );
		}

		return $file_name;
	}

	/**
	 * enqueue_inline_js
	 * Hand the combined "Internal" JS to the jQuery-dependent eael-general handle.
	 */
	public function enqueue_inline_js() {
		// Front end only: the editor preview iframe keeps the self-contained print below,
		// and nothing to attach means nothing to do.
		if ( $this->is_edit_mode() || ! $this->custom_js ) {
			return;
		}

		// Attach the combined "Internal" JS to the already-enqueued, jQuery-dependent
		// `eael-general` handle instead of echoing a raw <script> with no declared
		// dependency. WordPress then prints it after jQuery, and JS delay/optimization
		// plugins (e.g. WP Rocket "Delay JavaScript Execution") keep the two together
		// rather than letting the blob run before jQuery exists and throw
		// "jQuery is not defined", which silently breaks every widget later in the blob
		// (#1038). Runs at wp_footer:9, before footer scripts print at :20.
		if ( ! wp_script_is( 'eael-general', 'enqueued' ) || wp_script_is( 'eael-general', 'done' ) ) {
			return;
		}

		wp_add_inline_script( 'eael-general', $this->custom_js, 'after' );
		$this->inline_js_offset = strlen( $this->custom_js );
	}

	/**
	 * add_inline_js
	 * Load inline js data
	 */
	public function add_inline_js() {

		if ( ! $this->custom_js ) {
			return;
		}

		// Editor preview iframe (?elementor-preview): no optimization plugins run there,
		// so keep the original self-contained inline print, including its own localize
		// object (the front end already localizes `eael-general`).
		if ( $this->is_edit_mode() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			printf( '<script>%1$s</script>', 'var localize =' . wp_json_encode( $this->localize_objects ) );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			printf( '<script id="eael-inline-js">%s</script>', $this->custom_js );
			return;
		}

		if ( ! $this->is_preview_mode() ) {
			return;
		}

		// Front end: enqueue_inline_js() already handed everything accumulated up to
		// wp_footer:9 to the eael-general handle. Print only whatever arrived afterwards
		// (rare — e.g. a Theme Builder footer rendered later) the legacy way so those
		// late widgets keep working.
		$remainder = (string) substr( $this->custom_js, $this->inline_js_offset );

		if ( '' !== $remainder ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			printf( '<script id="eael-inline-js">%s</script>', $remainder );
		}
	}

	/**
	 * add_inline_css
	 * Load inline css file
	 */
	public function add_inline_css() {
		if ( $this->is_edit_mode() || $this->is_preview_mode() ) {
			if ( $this->css_strings ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				printf( '<style id="eael-inline-css">%s</style>', $this->css_strings );
			}
		}
	}

	public function register_script() {
		$css_deps   = [ 'elementor-frontend' ];
		$js_deps    = [ 'jquery' ];
		$theme      = wp_get_theme(); // gets the current theme
		$theme_data = $theme->parent() ? $theme->parent() : $theme;
		if ( 'Hello Elementor' === $theme_data->name && version_compare( $theme_data->Version, '2.1.0', '>=' ) && wp_style_is( 'hello-elementor-theme-style', 'registered' ) ) {
			array_unshift( $css_deps, 'hello-elementor-theme-style' );
		} elseif ( in_array( 'Astra', [ $theme->name, $theme->parent_theme ] ) && wp_style_is( 'astra-theme-css', 'registered' ) ) {
			array_unshift( $css_deps, 'astra-theme-css' );
		} elseif ( in_array( 'XStore', [ $theme->name, $theme->parent_theme ] ) ) {
			$js_deps[] = 'etheme';
		}

		if ( class_exists( 'Cartflows_Loader' ) && wcf()->utils->is_step_post_type() ) {
			$css_deps = [ 'elementor-frontend' ];
		}

		wp_register_script( 'eael-general', EAEL_PLUGIN_URL . 'assets/front-end/js/view/general.min.js', $js_deps, EAEL_PLUGIN_VERSION, true );
		wp_register_style( 'eael-general', EAEL_PLUGIN_URL . "assets/front-end/css/view/general.min.css", $css_deps, EAEL_PLUGIN_VERSION );
	}

	/**
	 * load_common_asset
	 * Load common asset file
	 */
	public function load_commnon_asset() {
		wp_register_style(
			'font-awesome-5-all',
			ELEMENTOR_ASSETS_URL . 'lib/font-awesome/css/all.min.css',
			false,
			EAEL_PLUGIN_VERSION
		);

		wp_register_style(
			'font-awesome-4-shim',
			ELEMENTOR_ASSETS_URL . 'lib/font-awesome/css/v4-shims.min.css',
			false,
			EAEL_PLUGIN_VERSION
		);

		wp_register_script( // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter -- Kept in the header; moving it would change script load order on existing sites.
			'font-awesome-4-shim',
			ELEMENTOR_ASSETS_URL . 'lib/font-awesome/js/v4-shims.min.js',
			false,
			EAEL_PLUGIN_VERSION
		);

		// register reading progress assets
		wp_register_style(
			'eael-reading-progress',
			EAEL_PLUGIN_URL . 'assets/front-end/css/view/reading-progress.min.css',
			false,
			EAEL_PLUGIN_VERSION
		);

		wp_register_script( // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter -- Kept in the header; moving it would change script load order on existing sites.
			'eael-reading-progress',
			EAEL_PLUGIN_URL . 'assets/front-end/js/view/reading-progress.min.js',
			[ 'jquery' ],
			EAEL_PLUGIN_VERSION
		);

		// register Table of contents assets
		wp_register_style(
			'eael-table-of-content',
			EAEL_PLUGIN_URL . 'assets/front-end/css/view/table-of-content.min.css',
			false,
			EAEL_PLUGIN_VERSION
		);

		wp_register_script( // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter -- Kept in the header; moving it would change script load order on existing sites.
			'eael-table-of-content',
			EAEL_PLUGIN_URL . 'assets/front-end/js/view/table-of-content.min.js',
			[ 'jquery' ],
			EAEL_PLUGIN_VERSION
		);

		// register scroll to top assets
		wp_register_style(
			'eael-scroll-to-top',
			EAEL_PLUGIN_URL . 'assets/front-end/css/view/scroll-to-top.min.css',
			false,
			EAEL_PLUGIN_VERSION
		);

		wp_register_script( // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter -- Kept in the header; moving it would change script load order on existing sites.
			'eael-scroll-to-top',
			EAEL_PLUGIN_URL . 'assets/front-end/js/view/scroll-to-top.min.js',
			[ 'jquery' ],
			EAEL_PLUGIN_VERSION
		);

		// register custom cursor assets
		do_action( 'eael/register_custom_cursor_assets' );

		// localize object
		$this->localize_objects = apply_filters( 'eael/localize_objects', [
			'ajaxurl'            => admin_url( 'admin-ajax.php' ),
			'nonce'              => wp_create_nonce( 'essential-addons-elementor' ),
			'i18n'               => [
				'added'   => __( 'Added ', 'essential-addons-for-elementor-lite' ),
				'compare' => __( 'Compare', 'essential-addons-for-elementor-lite' ),
				'loading' => esc_html__( 'Loading...', 'essential-addons-for-elementor-lite' )
			],
			'eael_translate_text' => [
				'required_text' => esc_html__( 'is a required field', 'essential-addons-for-elementor-lite' ),
				'invalid_text'  => esc_html__( 'Invalid', 'essential-addons-for-elementor-lite' ),
				'billing_text'  => esc_html__( 'Billing', 'essential-addons-for-elementor-lite' ),
				'shipping_text' => esc_html__( 'Shipping', 'essential-addons-for-elementor-lite' ),
                'fg_mfp_counter_text' => apply_filters( 'eael/filterble-gallery/mfp-counter-text', __( 'of', 'essential-addons-for-elementor-lite' ) ),
			],
			'page_permalink'     => get_the_permalink(),
			'redirect_hosts'     => self::get_redirect_hosts(),
			'cart_redirectition' => get_option( 'woocommerce_cart_redirect_after_add' ),
			'cart_page_url'      => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
			'el_breakpoints'     => ( isset( Plugin::$instance->breakpoints ) && method_exists( Plugin::$instance->breakpoints, 'get_breakpoints_config' ) ) ? Plugin::$instance->breakpoints->get_breakpoints_config() : '',
		] );

		if ( ! $this->should_print_nonce() ) {
			unset( $this->localize_objects['nonce'] );
		}
	}

	/**
	 * Whether the 'essential-addons-elementor' nonce goes into the page's
	 * `localize` object.
	 *
	 * The front-end scripts fetch it on demand through eael_get_token
	 * (eael.getNonce()), so a logged-out page does not need it. Printing it
	 * there keeps page caches from serving the page as a static file, and a
	 * cached copy that outlives the nonce sends a dead token. (#1073)
	 *
	 * It is still printed:
	 * - for logged-in users and in the editor or preview, whose pages are not
	 *   cached and whose editor scripts read it directly;
	 * - when an older Pro build is active, because its front-end scripts read
	 *   localize.nonce directly. Pro builds that fetch it on demand return
	 *   true from 'eael/pro/fetches_nonce_on_demand'.
	 * - when the generated-asset folder cannot be written to, because its
	 *   files may still hold an older version's widget code, which reads
	 *   localize.nonce directly (see has_asset()).
	 *
	 * @return bool
	 */
	protected function should_print_nonce() {
		$print = is_user_logged_in()
			|| $this->is_edit()
			|| ( defined( 'EAEL_PRO_PLUGIN_VERSION' ) && ! apply_filters( 'eael/pro/fetches_nonce_on_demand', false ) )
			|| ( file_exists( EAEL_ASSET_PATH ) && ! wp_is_writable( EAEL_ASSET_PATH ) );

		/**
		 * Filters whether the front-end `localize` object carries a nonce.
		 *
		 * Return true if custom code reads `localize.nonce` without calling
		 * eael.getNonce().
		 *
		 * @since 6.8.14
		 *
		 * @param bool $print Whether to print the nonce.
		 */
		return (bool) apply_filters( 'eael/localize_objects/print_nonce', $print );
	}





	/**
	 * Hosts a front-end script may send the visitor to: the site's own hosts
	 * plus the ones added through the core `allowed_redirect_hosts` filter,
	 * the same list `wp_validate_redirect()` accepts.
	 *
	 * @return string[]
	 */
	public static function get_redirect_hosts() {
		$hosts = [
			wp_parse_url( home_url(), PHP_URL_HOST ),
			wp_parse_url( site_url(), PHP_URL_HOST ),
		];
		$hosts = apply_filters( 'allowed_redirect_hosts', array_values( array_filter( $hosts ) ), '' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
		$hosts = array_filter( (array) $hosts, 'is_string' );

		return array_values( array_unique( array_map( 'strtolower', $hosts ) ) );
	}

	/**
	 * Version for a generated eael-{post_id}.css/js file.
	 *
	 * The file is rebuilt when Lite or Pro is updated, but its URL stays the
	 * same, so the version must change too: otherwise a browser or CDN keeps
	 * serving the old copy. That matters when the scripts and the page's
	 * `localize` object change together, as with the on-demand nonce (#1073):
	 * an old copy reads `localize.nonce`, which logged-out pages no longer
	 * carry.
	 *
	 * @return string
	 */
	protected function generated_asset_version() {
		$version = get_post_modified_time() . '-' . EAEL_PLUGIN_VERSION;

		if ( defined( 'EAEL_PRO_PLUGIN_VERSION' ) ) {
			$version .= '-' . EAEL_PRO_PLUGIN_VERSION;
		}

		return $version;
	}

	/**
	 * enqueue_asset
	 *
	 * @param int $post_id
	 * @param array $elements
	 * @param string $context
	 */
	public function enqueue_asset( $post_id = null, $elements = [], $context = 'view' ) {
		$dynamic_asset_id = ( $post_id ? '-' . $post_id : '' );

		if ( $this->css_print_method == 'internal' ) {
			$this->css_strings .= $this->elements_manager->generate_strings( $elements, $context, 'css' );
		} else {
			if ( ! $this->has_asset( $post_id, 'css' ) ) {
				$this->elements_manager->generate_script( $post_id, $elements, $context, 'css' );
			}

			wp_enqueue_style(
				'eael' . $dynamic_asset_id,
				$this->safe_url( EAEL_ASSET_URL . '/' . 'eael' . $dynamic_asset_id . '.css' ),
				[ 'eael-general' ],
				$this->generated_asset_version()
			);
		}

		// Libraries WordPress core already ships (e.g. imagesloaded) load by handle.
		$js_handles = $this->elements_manager->generate_handle_dependency( $elements, $context, 'js' );

		if ( $this->js_print_method == 'internal' ) {
			foreach ( $js_handles as $js_handle ) {
				wp_enqueue_script( $js_handle );
			}

			if ( in_array( 'imagesloaded', $js_handles, true ) && ! in_array( 'internal', $this->imagesloaded_bridged, true ) ) {
				$this->imagesloaded_bridged[] = 'internal';
				$this->custom_js             .= $this->imagesloaded_jquery_bridge();
			}

			$this->custom_js .= $this->elements_manager->generate_strings( $elements, $context, 'js' );
		} else {
			if ( ! $this->has_asset( $post_id, 'js' ) ) {
				$this->elements_manager->generate_script( $post_id, $elements, $context, 'js' );
			}

			$handle = 'eael' . $dynamic_asset_id;

			wp_enqueue_script(
				$handle,
				$this->safe_url( EAEL_ASSET_URL . '/' . 'eael' . $dynamic_asset_id . '.js' ),
				array_merge( [ 'eael-general' ], $js_handles ),
				$this->generated_asset_version(),
				true
			);

			if ( in_array( 'imagesloaded', $js_handles, true ) && ! in_array( $handle, $this->imagesloaded_bridged, true ) ) {
				$this->imagesloaded_bridged[] = $handle;
				wp_add_inline_script( $handle, $this->imagesloaded_jquery_bridge(), 'before' );
			}
		}
	}

	/**
	 * imagesloaded_jquery_bridge
	 *
	 * Core's imagesloaded only adds `$.fn.imagesLoaded` when jQuery is already
	 * on the page as it loads, and its handle does not depend on jQuery. EA's
	 * scripts call the jQuery form, so register it once both are loaded.
	 *
	 * @return string
	 */
	protected function imagesloaded_jquery_bridge() {
		return 'window.jQuery&&window.imagesLoaded&&!jQuery.fn.imagesLoaded&&imagesLoaded.makeJQueryPlugin&&imagesLoaded.makeJQueryPlugin(jQuery);';
	}

	/**
	 * delete_cache_data
	 *
	 * @param int $post_id
	 */
	public function delete_cache_data( $post_id ) {
		$this->elements_manager->remove_files( $post_id );

		delete_post_meta( $post_id, '_eael_custom_js' );
		delete_post_meta( $post_id, '_eael_widget_elements' );
	}

	/**
	 * has_asset
	 *
	 * @param int $post_id
	 * @param string $file
	 *
	 * @return bool
	 */
	public function has_asset( $post_id, $file = 'css' ) {
		$path = $this->safe_path( EAEL_ASSET_PATH . '/' . 'eael' . ( $post_id ? '-' . $post_id : '' ) . '.' . $file );

		if ( ! file_exists( $path ) ) {
			return false;
		}

		// A file written by another Lite or Pro version holds that version's
		// widget code: report it missing so it is rewritten in place. If the
		// folder cannot be written to, keep using it rather than rebuild it
		// on every request; should_print_nonce() then prints the nonce that
		// old widget code reads. (#1073)
		return Elements_Manager::is_current_asset( $path ) || ! wp_is_writable( EAEL_ASSET_PATH );
	}

	public function load_custom_js( $post_id ) {
		static $post_ids_array = [];

		if ( in_array( $post_id, $post_ids_array ) ) {
			return false;
		}

		$post_ids_array[] = $post_id;

		if ( ! $this->custom_js_enable ) {
			return false;
		}

		$custom_js = get_post_meta( $post_id, '_eael_custom_js', true );
		if ( $custom_js ) {
			// add semicolon if someone misses adding this in custom js code .
			$this->custom_js .= $custom_js.';';
		}
	}

	/**
	 * is_edit
	 * check is edit page
	 * @return bool
	 */
	public function is_edit() {
		return (
			Plugin::instance()->editor->is_edit_mode() ||
			Plugin::instance()->preview->is_preview_mode() ||
			is_preview()
		);
	}

	/**
	 * set_main_page
	 *
	 * @param $post_id
	 */
	protected function set_main_page( $post_id ) {
		$this->main_page = get_post_meta( $post_id, '_elementor_template_type', true ) == 'wp-page';
	}

}

<?php

namespace Essential_Addons_Elementor\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

use Elementor\Plugin;
use Essential_Addons_Elementor\Traits\Library;

class Elements_Manager {
	use Library;

	/**
	 * custom key name which are used for store widget list in option table
	 */
	const ELEMENT_KEY = '_eael_widget_elements';

	/**
	 * This is hold custom js data in option table
	 */
	const JS_KEY = '_eael_custom_js';

	/**
	 * Bundled library files replaced by the WordPress core script handle of the
	 * same library (Guideline 13). Essential Addons Pro still lists these paths
	 * in its config, so they map to the handle instead of being read from disk.
	 */
	const CORE_LIBRARY_FILES = [
		'assets/front-end/js/lib-view/imagesloaded/imagesloaded.pkgd.min.js' => 'imagesloaded',
	];

	public $css_print_method;
	public $js_print_method;

	/**
	 * Post id
	 * @var string
	 */
	protected $post_id;

	/**
	 * registered element list from essential addons settings
	 * @var array
	 */
	protected $registered_elements;

	/**
	 * registered extensions list from essential addons settings
	 * @var array
	 */
	protected $registered_extensions;

	/**
	 * __construct
	 * @param array $registered_elements
	 * @param array $registered_extensions
	 */
	public function __construct( $registered_elements, $registered_extensions ) {
		$this->registered_elements   = $registered_elements;
		$this->registered_extensions = $registered_extensions;
		add_action( 'elementor/editor/after_save', array( $this, 'eael_elements_cache' ), 10, 2 );
	}

	/**
	 * eael_elements_cache
	 * Save widget name list in option table for improve performance.
	 * @param int $post_id
	 * @param array $data
	 */
	public function eael_elements_cache( $post_id, $data ) {
		$widget_list  = $this->get_widget_list( $data );
		$page_setting = get_post_meta( $post_id, '_elementor_page_settings', true );
		$custom_js    = isset( $page_setting['eael_custom_js'] ) ? trim( $page_setting['eael_custom_js'] ) : '';
		$this->save_widgets_list( $post_id, $widget_list, $custom_js );
	}

	/**
	 * get_widget_list
	 * get widget names
	 * @param array $data
	 * @param array $visited_templates Global widget templates already being scanned
	 *                                 on this path, keyed by id.
	 *
	 * @return array
	 */
	public function get_widget_list( $data, $visited_templates = [] ) {
		$widget_list = [];
		$replace     = $this->replace_widget_name();

		if ( is_object( Plugin::$instance->db ) ) {
			Plugin::$instance->db->iterate_data( $data, function ( $element ) use ( &$widget_list, $replace, $visited_templates ) {

				if ( empty( $element['widgetType'] ) ) {
					$type = $element['elType'];
				} else {
					$type = $element['widgetType'];
				}

				if ( ! empty( $element['widgetType'] ) && $element['widgetType'] === 'global' ) {
					$template_id = isset( $element['templateID'] ) ? absint( $element['templateID'] ) : 0;

					// A global widget can resolve back to a template already being
					// scanned; following it again would recurse until PHP crashes.
					if ( ! $template_id || isset( $visited_templates[ $template_id ] ) ) {
						return;
					}
					$visited_templates[ $template_id ] = true;

					$document = Plugin::$instance->documents->get( $template_id );
					$type     = is_object( $document ) ? current( $this->get_widget_list( $document->get_elements_data(), $visited_templates ) ) : $type;

					if ( ! empty( $type ) ) {
						$type = 'eael-' . $type;
					}
				}

				if ( ! empty( $type ) && ! is_array( $type ) ) {

					if ( isset( $replace[ $type ] ) ) {
						$type = $replace[ $type ];
					}

					if ( strpos( $type, 'eael-' ) !== false ) {

						$type = str_replace( 'eael-', '', $type );
						if ( ! isset( $widget_list[ $type ] ) ) {
							$widget_list[ $type ] = $type;
						}
					}

					$widget_list += $this->get_extension_list( $element );
				}

			} );
		}

		return $widget_list;
	}

	/**
	 * get_element_list
	 * get cached widget list
	 * @param $post_id
	 *
	 * @return bool
	 */
	public function get_element_list( $post_id ) {

		if ( is_object( Plugin::instance()->editor ) && Plugin::instance()->editor->is_edit_mode() ) {
			return false;
		}

		if ( $this->has_exist( $post_id ) ) {
			return false;
		}

		$document = is_object( Plugin::$instance->documents ) ? Plugin::$instance->documents->get( $post_id ) : [];
		$data     = is_object( $document ) ? $document->get_elements_data() : [];
		$data     = $this->get_widget_list( $data );
		$this->save_widgets_list( $post_id, $data, false );

		return true;
	}

	/**
	 * get_extension_list
	 * get extension name those name had been changed for some reason.
	 * @param array $element
	 *
	 * @return array
	 */
	public function get_extension_list( $element ) {
		$list = [];
		if ( isset( $element['elType'] ) && ( $element['elType'] == 'section' || $element['elType'] == 'container' ) ) {
			if ( ! empty( $element['settings']['eael_particle_switch'] ) ) {
				$list['section-particles'] = 'section-particles';
			}
			if ( ! empty( $element['settings']['eael_parallax_switcher'] ) ) {
				$list['section-parallax'] = 'section-parallax';
			}
		} else {
			if ( ! empty( $element['settings']['eael_tooltip_section_enable'] ) ) {
				$list['tooltip-section'] = 'tooltip-section';
			}
			if ( ! empty( $element['settings']['eael_ext_content_protection'] ) ) {
				$list['content-protection'] = 'content-protection';
			}
		}

		if ( ! empty( $element['settings']['eael_wrapper_link_switch'] ) ) {
			$list['wrapper-link'] = 'wrapper-link';
		}
		if ( ! empty( $element['settings']['eael_enable_custom_cursor'] ) || ! empty( $element['settings']['eael_cursor_trail_show'] ) ) {
			$list['custom-cursor'] = 'custom-cursor';
		}
		
		if ( ! empty( $element['settings']['eael_ext_advanced_dynamic_tags'] ) ) {
			$list['advanced-dynamic-tags'] = 'advanced-dynamic-tags';
		}

		//Smooth Animation
		if ( ! empty( $element['settings']['eael_smooth_animation_section'] ) ) {
			$list['smooth-animation'] = 'smooth-animation';
		}

		//Hover Interactions
		if ( ! empty( $element['settings']['eael_hover_effect_switch'] ) ) {
			$list['special-hover-effect'] = 'special-hover-effect';
		}

		//Liquid Glass Effects
		if ( ! empty( $element['settings']['eael_liquid_glass_effect_switch'] ) ) {
			$list['liquid-glass-effect'] = 'liquid-glass-effect';
		}
        
        // Vertical Text Orientation
		if ( ! empty( $element['settings']['eael_vertical_text_orientation_switch'] ) ) {
			$list['vertical-text-orientation'] = 'vertical-text-orientation';
		}

		//Image Masking
		if ( ! empty( $element['settings']['eael_enable_image_masking'] ) ) {
			$list['image-masking'] = 'image-masking';
		}

		//Advanced Slider
		if ( ! empty( $element['settings']['eael_enable_advanced_slider'] ) ) {
			$list['advanced-slider'] = 'advanced-slider';
		}

		return $list;
	}

	/*
	 * replace_widget_name
	 * Added backward compatibility
	 */
	public static function replace_widget_name() {
		return [
			'eicon-woocommerce'               => 'eael-product-grid',
			'eael-countdown'                  => 'eael-count-down',
			'eael-creative-button'            => 'eael-creative-btn',
			'eael-team-member'                => 'eael-team-members',
			'eael-testimonial'                => 'eael-testimonials',
			'eael-weform'                     => 'eael-weforms',
			'eael-cta-box'                    => 'eael-call-to-action',
			'eael-dual-color-header'          => 'eael-dual-header',
			'eael-pricing-table'              => 'eael-price-table',
			'eael-filterable-gallery'         => 'eael-filter-gallery',
			'eael-one-page-nav'               => 'eael-one-page-navigation',
			'eael-interactive-card'           => 'eael-interactive-cards',
			'eael-image-comparison'           => 'eael-img-comparison',
			'eael-dynamic-filterable-gallery' => 'eael-dynamic-filter-gallery',
			'eael-google-map'                 => 'eael-adv-google-map',
			'eael-instafeed'                  => 'eael-instagram-gallery',
			'eael-ninja'                      => 'eael-ninja-form',
		];
	}

	/**
	 * save_widgets_list
	 * save widget list and custom js data in option table
	 * @param int $post_id
	 * @param array $list
	 * @param string $custom_js
	 *
	 * @return bool|mixed
	 */
	public function save_widgets_list( $post_id, $list, $custom_js = '' ) {

		if ( \defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return $post_id;
		}

		$documents = is_object( Plugin::$instance->documents ) ? Plugin::$instance->documents->get( $post_id ) : [];

		if ( ! in_array( get_post_status( $post_id ), [ 'publish', 'private' ] ) || ( is_object( $documents ) && ! $documents->is_built_with_elementor() ) ) {
			return false;
		}

		if ( in_array( get_post_meta( $post_id, '_elementor_template_type', true ), $this->excluded_template_type() ) ) {
			return false;
		}

		if ( $custom_js !== false ) {
			update_post_meta( $post_id, '_eael_custom_js', $custom_js );
		}

		if ( md5( implode( '', (array) $list ) ) == md5( implode( '', (array) get_post_meta( $post_id, self::ELEMENT_KEY, true ) ) ) ) {
			return false;
		}

		try {
			update_post_meta( $post_id, self::ELEMENT_KEY, $list );
			$this->remove_files( $post_id );

			if ( $this->has_exist( $post_id ) ) {
				$this->update_asset( $post_id, $list );
			}

			return true;
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * First line of every generated eael-{post_id}.css/js file.
	 *
	 * It names the Lite and Pro versions that wrote the file. A file whose
	 * first line differs was written by another version and holds that
	 * version's widget code, so Asset_Builder::has_asset() has it rewritten.
	 * This covers every way a version changes (WordPress updater, FTP, git
	 * or Composer deploy, rollback) and leaves the file in place meanwhile,
	 * because a page cache can keep serving HTML that links to it. (#1073)
	 *
	 * @return string
	 */
	public static function asset_stamp() {
		$version = EAEL_PLUGIN_VERSION . ( defined( 'EAEL_PRO_PLUGIN_VERSION' ) ? '-' . EAEL_PRO_PLUGIN_VERSION : '' );

		return '/* eael-assets ' . $version . " */\n";
	}

	/**
	 * Whether a generated file was written by the running Lite and Pro versions.
	 *
	 * @param string $path Full path of the file.
	 *
	 * @return bool
	 */
	public static function is_current_asset( $path ) {
		$stamp = self::asset_stamp();

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.PHP.NoSilencedErrors.Discouraged -- reads the first line of a local file; it may be removed by another request meanwhile.
		return @file_get_contents( $path, false, null, 0, strlen( $stamp ) ) === $stamp;
	}

	/**
	 * generate_script
	 * create js/css file as per widget loaded in page
	 * @param int $post_id
	 * @param array $elements
	 * @param string $context
	 * @param string $ext
	 */
	public function generate_script( $post_id, $elements, $context, $ext ) {
		// if folder not exists, create new folder
		if ( ! file_exists( EAEL_ASSET_PATH ) ) {
			wp_mkdir_p( EAEL_ASSET_PATH );
		}

		// naming asset file
		$file_name = 'eael' . ( $post_id ? '-' . $post_id : '' ) . '.' . $ext;

		// output asset string
		$output = self::asset_stamp() . $this->generate_strings( $elements, $context, $ext );

		// write to file
		$file_path = $this->safe_path( EAEL_ASSET_PATH . DIRECTORY_SEPARATOR . $file_name );

		// An existing file is rewritten after a version change while pages,
		// cached ones too, may be loading it. Write a temporary file and
		// rename it over the old one, so a request never reads a half-written
		// file. (#1073)
		$temp_path = $file_path . '.' . uniqid( '', true ) . '.tmp';

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged -- a failure is handled below.
		if ( false === @file_put_contents( $temp_path, $output ) ) {
			if ( file_exists( $temp_path ) ) {
				wp_delete_file( $temp_path );
			}

			// The folder cannot be written to or the disk is full. Keep an
			// existing file rather than truncate it with a direct write.
			if ( ! file_exists( $file_path ) ) {
				file_put_contents( $file_path, $output );
			}

			return;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPress.PHP.NoSilencedErrors.Discouraged -- atomic replace; the WP_Filesystem API has no rename.
		if ( @rename( $temp_path, $file_path ) ) {
			return;
		}

		// Rename can fail on Windows while the old file is open.
		wp_delete_file( $temp_path );
		file_put_contents( $file_path, $output );
	}

	/**
	 * generate_strings
	 * Load assets for inline loading
	 * @param string $elements
	 * @param string $context
	 * @param string $ext
	 *
	 * @return string
	 */
	public function generate_strings( $elements, $context, $ext ) {
		$output = '';

		$paths = $this->generate_dependency( $elements, $context, $ext );

		if ( ! empty( $paths ) ) {
			foreach ( $paths as $path ) {
				$output .= file_get_contents( $this->safe_path( $path ) );
			}
		}

		return $output;
	}

	/**
	 * generate_dependency
	 * Load core library for widget list which are defined on config.php file
	 * @param array $elements
	 * @param string $context
	 * @param string $type
	 *
	 * @return array
	 */
	public function generate_dependency( $elements, $context, $type ) {
		$lib  = [ 'view' => [], 'edit' => [] ];
		$self = [ 'general' => [], 'view' => [], 'edit' => [] ];

		if ( $type == 'js' ) {
			$self['general'][] = EAEL_PLUGIN_PATH . 'assets/front-end/js/view/general.min.js';
			$self['edit'][]    = EAEL_PLUGIN_PATH . 'assets/front-end/js/edit/promotion.min.js';
		} else if ( $type == 'css' && ! $this->is_edit_mode() ) {
			$self['view'][] = EAEL_PLUGIN_PATH . "assets/front-end/css/view/general.min.css";
		}

		foreach ( $elements as $element ) {

			if ( isset( $this->registered_elements[ $element ] ) ) {
				if ( ! empty( $this->registered_elements[ $element ]['dependency'][ $type ] ) ) {
					foreach ( $this->registered_elements[ $element ]['dependency'][ $type ] as $file ) {
						if ( ! empty( $file['type'] ) && ! empty( $file['context'] ) && ! empty( $file['file'] ) && ! $this->core_handle( $file ) ) {
							${$file['type']}[ $file['context'] ][] = $file['file'];
						}
					}
				}
			} elseif ( isset( $this->registered_extensions[ $element ] ) ) {
				if ( ! empty( $this->registered_extensions[ $element ]['dependency'][ $type ] ) ) {
					foreach ( $this->registered_extensions[ $element ]['dependency'][ $type ] as $file ) {
						if ( ! empty( $file['type'] ) && ! empty( $file['context'] ) && ! empty( $file['file'] ) && ! $this->core_handle( $file ) ) {
							${$file['type']}[ $file['context'] ][] = $file['file'];
						}
					}
				}
			}
		}

		if ( $context == 'view' ) {
			return array_unique( array_merge( $lib['view'], $self['view'] ) );
		}

		return array_unique( array_merge( $lib['view'], $lib['edit'], $self['edit'], $self['view'] ) );
	}

	/**
	 * generate_handle_dependency
	 * WordPress script/style handles the given elements depend on, from
	 * config entries that name a `handle` instead of a `file`.
	 *
	 * @param array  $elements
	 * @param string $context view|edit
	 * @param string $type    js|css
	 *
	 * @return array
	 */
	public function generate_handle_dependency( $elements, $context, $type ) {
		$handles = [];

		foreach ( $elements as $element ) {
			if ( isset( $this->registered_elements[ $element ] ) ) {
				$config = $this->registered_elements[ $element ];
			} elseif ( isset( $this->registered_extensions[ $element ] ) ) {
				$config = $this->registered_extensions[ $element ];
			} else {
				continue;
			}

			if ( empty( $config['dependency'][ $type ] ) ) {
				continue;
			}

			foreach ( $config['dependency'][ $type ] as $file ) {
				if ( 'view' === $context && ( empty( $file['context'] ) || 'view' !== $file['context'] ) ) {
					continue;
				}

				$handle = $this->core_handle( $file );
				if ( $handle ) {
					$handles[] = $handle;
				}
			}
		}

		return array_values( array_unique( $handles ) );
	}

	/**
	 * The WordPress handle a config dependency entry stands for, if any.
	 *
	 * @param array $file Dependency entry from config.php.
	 *
	 * @return string Empty when the entry is a plain file.
	 */
	protected function core_handle( $file ) {
		if ( ! empty( $file['handle'] ) ) {
			return $file['handle'];
		}

		if ( ! empty( $file['file'] ) ) {
			foreach ( self::CORE_LIBRARY_FILES as $path => $handle ) {
				if ( EAEL_PLUGIN_PATH . $path === $file['file'] ) {
					return $handle;
				}
			}
		}

		return '';
	}

	/**
	 * has_exist
	 * @param $post_id
	 * check widget list already saved in option table weather load or not
	 * @return bool
	 */
	public function has_exist( $post_id ) {
		$status = get_post_meta( $post_id, self::ELEMENT_KEY, true );

		return ! empty( $status );
	}

	/**
	 * update_asset
	 * @param int $post_id
	 * @param  $elements
	 */
	public function update_asset( $post_id, $elements ) {

		if ( $this->css_print_method != 'internal' ) {
			$this->generate_script( $post_id, $elements, 'view', 'css' );
		}

		if ( $this->js_print_method != 'internal' ) {
			$this->generate_script( $post_id, $elements, 'view', 'js' );
		}

	}

	/**
	 * excluded_template_type
	 * @return string[]
	 */
	public function excluded_template_type() {
		return [
			'kit',
		];
	}
}

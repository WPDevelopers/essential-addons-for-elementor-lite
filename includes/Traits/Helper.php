<?php

namespace Essential_Addons_Elementor\Traits;

if ( !defined( 'ABSPATH' ) ) {
    exit;
} // Exit if accessed directly

use Elementor\Plugin;
use \Elementor\Controls_Manager;
use \Elementor\Group_Control_Border;
use \Elementor\Group_Control_Box_Shadow;
use \Essential_Addons_Elementor\Classes\Helper as HelperClass;

trait Helper
{
    use Template_Query;

    /**
     * Woo Checkout
     */


    /** Filter to add plugins to the TOC list.
     *
     * @param array TOC plugins.
     *
     * @return mixed
     * @since  3.9.3
     */
    public function toc_rank_math_support( $toc_plugins ) {
        $toc_plugins[ 'essential-addons-for-elementor-lite/essential_adons_elementor.php' ] = __( 'Essential Addons for Elementor', 'essential-addons-for-elementor-lite' );
        return $toc_plugins;
    }

    /**
     * Save typeform access token
     *
     * @since  4.0.2
     */
    public function typeform_auth_handle() {
	    // admin_init also fires on admin-ajax.php, where it runs for logged-out
	    // visitors and skips the menu page's capability check. The OAuth provider
	    // only ever redirects back to admin.php, so refuse AJAX requests outright,
	    // and require the capability that manages the plugin's settings.
	    if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
		    return;
	    }

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	    if ( !empty($_GET[ 'page' ]) && 'eael-settings' === sanitize_text_field( wp_unslash( $_GET[ 'page' ] ) ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		    if ( !empty( $_GET[ 'typeform_tk' ] ) && !empty( $_GET[ 'pr_code' ] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			    if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET[ 'pr_code' ] ) ), 'eael_typeform_connect' ) ) {
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				    update_option( 'eael_save_typeform_personal_token', sanitize_text_field( wp_unslash( $_GET[ 'typeform_tk' ] ) ), false );
			    }
		    }
	    }
    }

    /*****************************
     *
     * Compatibility for Pro
     *
     * @since  4.2.4
     */
    public function eael_get_page_templates( $type = null ) {
        return HelperClass::get_elementor_templates( $type );
    }

    public function eael_query_controls() {
        return do_action( 'eael/controls/query', $this );
    }

    public function eael_layout_controls() {
        return do_action( 'eael/controls/layout', $this );
    }

    public function eael_load_more_button_style() {
        return do_action( 'eael/controls/load_more_button_style', $this );
    }

    public function eael_read_more_button_style() {
        return do_action( 'eael/controls/read_more_button_style', $this );
    }

    public function eael_controls_custom_positioning( $_1, $_2, $_3, $_4 ) {
        return do_action( 'eael/controls/custom_positioning', $this, $_1, $_2, $_3, $_4 );
    }

    public function eael_get_all_types_post() {
        return HelperClass::get_post_types();
    }

    public function eael_get_pages() {
        return HelperClass::get_post_list( 'page' );
    }

    public function eael_woocommerce_product_categories_by_id() {
        return HelperClass::get_terms_list( 'product_cat' );
    }

    public function fix_old_query( $settings ) {
        return HelperClass::fix_old_query( $settings );
    }

    public function eael_get_query_args( $settings ) {
        return HelperClass::get_query_args( $settings );
    }

    public function eael_get_tags( $args ) {
        return HelperClass::get_tags_list( $args );
    }

    public function eael_get_taxonomies_by_post( $args ) {
        return HelperClass::get_taxonomies_by_post( $args );
    }

	/**
	 * It returns the widget settings provided the page id and widget id
	 * @param int $page_id Page ID where the widget is used
	 * @param string $widget_id the id of the widget whose settings we want to fetch
	 *
	 * @return array
	 */
	public function eael_get_widget_settings( $page_id, $widget_id ) {
		if ( ! \Essential_Addons_Elementor\Classes\Helper::eael_widget_settings_readable( $page_id ) ) {
			return [];
		}
		$document = Plugin::$instance->documents->get( $page_id );
		$settings = [];
		if ( $document ) {
			$elements    = Plugin::instance()->documents->get( $page_id )->get_elements_data();
			$widget_data = $this->find_element_recursive( $elements, $widget_id );
            if(!empty($widget_data)) {
                $widget      = Plugin::instance()->elements_manager->create_element_instance( $widget_data );
                if ( $widget ) {
                    $settings    = $widget->get_settings_for_display();
                }
            }
		}
		return $settings;
	}
	/**
	 * It store data temporarily for 5 mins by default
	 *
	 * @param     $name
	 * @param     $data
	 * @param int $time time in seconds. Default is 300s = 5 minutes
	 *
	 * @return bool it returns true if the data saved, otherwise, false returned.
	 */
	public function eael_set_transient( $name, $data, $time = 300 ) {
		$time = !empty( $time ) ? (int) $time : ( 5 * MINUTE_IN_SECONDS );
		return set_transient( $name, $data, $time );
	}
    public function print_load_more_button($settings, $args, $plugin_type = 'free')
    {
        //@TODO; not all widget's settings contain posts_per_page name exactly, so adjust the settings before passing here or run a migration and make all settings key generalize for load more feature.
        if (!isset($this->page_id)) {
            if ( Plugin::$instance->documents->get_current() ) {
                $this->page_id = Plugin::$instance->documents->get_current()->get_main_id();
            }else{
                $this->page_id = null;
            }
        }

	    $max_page = empty( $args['max_page'] ) ? false : $args['max_page'];
	    unset( $args['max_page'] );

        if ( isset( $args['found_posts'], $args['posts_per_page'] ) && $args['found_posts'] <= $args['posts_per_page'] ){
	        $this->add_render_attribute( 'load-more', [ 'class' => 'hide-load-more' ] );
	        unset( $args['found_posts'] );
        }

	    $this->add_render_attribute( 'load-more', [
		    'class'          => "eael-load-more-button",
		    'id'             => "eael-load-more-btn-" . $this->get_id(),
		    'data-widget-id' => $this->get_id(),
		    'data-widget'    => $this->get_id(),
		    'data-page-id'   => $this->page_id,
		    'data-template'  => json_encode( [
			    'dir'       => $plugin_type,
			    'file_name' => $settings['loadable_file_name'],
			    'name'      => $this->process_directory_name()
		    ],
			    1 ),
		    'data-class'     => get_class( $this ),
		    'data-layout'    => isset( $settings['layout_mode'] ) ? $settings['layout_mode'] : "",
		    'data-page'      => 1,
		    'data-args'      => HelperClass::eael_signed_load_more_args( $args ),
	    ]);

	    if ( $max_page ) {
		    $this->add_render_attribute( 'load-more', [ 'data-max-page' => $max_page ] );
	    }

        if ( isset( $args['posts_per_page'] ) && $args['posts_per_page'] != '-1' ) {
            $this->add_render_attribute( 'load-more-wrap', 'class', 'eael-load-more-button-wrap' );
        
            if ( "eael-dynamic-filterable-gallery" == $this->get_name() ){
                $this->add_render_attribute( 'load-more-wrap', 'class', 'dynamic-filter-gallery-loadmore' );
            }
            
            if ( 'infinity' === $settings['show_load_more'] ) {
                $this->add_render_attribute( 'load-more-wrap', 'class', 'eael-infinity-scroll' );
                $this->add_render_attribute( 'load-more-wrap', 'data-offset', esc_attr( $settings['load_more_infinityscroll_offset'] ) );
            } else if ( ! ( 'true' == $settings['show_load_more'] || 1 == $settings['show_load_more'] || 'yes' == $settings['show_load_more'] ) ){
                $this->add_render_attribute( 'load-more-wrap', 'class', 'eael-force-hide' );
            }

            do_action( 'eael/global/before-load-more-button', $settings, $args, $plugin_type );
            ?>
            <div <?php $this->print_render_attribute_string( 'load-more-wrap' ); ?>>
                <button <?php $this->print_render_attribute_string( 'load-more' ); ?>>
                    <span class="eael-btn-loader button__loader"></span>
                    <span class="eael_load_more_text"><?php echo esc_html($settings['show_load_more_text']) ?></span>
                </button>
            </div>
            <?php 
            do_action( 'eael/global/after-load-more-button', $settings, $args, $plugin_type );
        }
    }

    public function eael_product_grid_script(){
		if ( version_compare( WC()->version, '3.0.0', '>=' ) ) {
			if ( current_theme_supports( 'wc-product-gallery-zoom' ) ) {
				wp_enqueue_script( 'zoom' );
			}
			if ( current_theme_supports( 'wc-product-gallery-slider' ) ) {
				wp_enqueue_script( 'flexslider' );
			}
			if ( current_theme_supports( 'wc-product-gallery-lightbox' ) ) {
				wp_enqueue_script( 'photoswipe-ui-default' );
				wp_enqueue_style( 'photoswipe-default-skin' );
				if ( has_action( 'wp_footer', 'woocommerce_photoswipe' ) === false ) {
					add_action( 'wp_footer', 'woocommerce_photoswipe', 15 );
				}
			}
            wp_enqueue_script( 'wc-add-to-cart-variation' );
			wp_enqueue_script( 'wc-single-product' );
		}
	}

	/**
	* Rating Markup
	*/
	public function eael_rating_markup( $html, $rating, $count ) {

		if ( 0 == $rating ) {
			$html  = '<div class="eael-star-rating star-rating">';
			$html .= wc_get_star_rating_html( $rating, $count );
			$html .= '</div>';
		}
		return $html;
	}

	public function eael_product_wrapper_class( $classes, $product_id, $widget_name ) {

		if ( ! is_plugin_active( 'woo-variation-swatches-pro/woo-variation-swatches-pro.php' ) ) {
			return $classes;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return $classes;
		}

		if ( $product->is_type( 'variable' ) ) {
			$classes[] = 'wvs-archive-product-wrapper';
		}

		return $classes;
	}

	public function eael_woo_cart_empty_action() {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( !empty( $_GET['empty_cart'] ) && 'yes' === sanitize_text_field( wp_unslash( $_GET['empty_cart'] ) ) ) {
			WC()->cart->empty_cart();
		}
	}

	/**
	 * Customize checkout fields.
	 */
	public function eael_customize_woo_checkout_fields( $fields ) {
		global $post;
        
        if ( ! is_object( $post ) || is_null( $post ) ) {
            return $fields;
        }

		$widgets    = get_post_meta( $post->ID, '_elementor_controls_usage', true );
		$widget_key = 'eael-woo-checkout';
		if ( ! $widgets ) {
			$widget_key = 'woo-checkout';
			$widgets    = get_post_meta( $post->ID, '_eael_widget_elements', true );
		}

		$eael_fields = get_post_meta( $post->ID, '_eael_checkout_fields_settings', true );

		if ( ! isset( $widgets[ $widget_key ] ) || empty( $eael_fields ) ) {
			return $fields;
		}

		$eael_fields = get_post_meta( $post->ID, '_eael_checkout_fields_settings', true );

		foreach ( $fields as $type => $field_sets ) {
			foreach ( $field_sets as $key => $field_set ) {
				if ( isset( $eael_fields[ $type ][ $key ]['label'] ) ) {
					$fields[ $type ][ $key ]['label'] = $eael_fields[ $type ][ $key ]['label'];
				}
				if ( isset( $eael_fields[ $type ][ $key ]['placeholder'] ) ) {
					$fields[ $type ][ $key ]['placeholder'] = $eael_fields[ $type ][ $key ]['placeholder'];
				}
			}
		}

		return $fields;
	}

    /**
	 * Update Checkout Cart Quantity via ajax call.
	 */
	public function eael_checkout_cart_qty_update() {
        if ( empty( $_POST['nonce'] ) || ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'essential-addons-elementor' ) ) ) {
            die( esc_html__( 'Permission Denied!', 'essential-addons-for-elementor-lite' ) );
        }

        $cart_item_key = !empty( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';
		$cart_item = WC()->cart->get_cart_item( $cart_item_key );

		// The item can be gone by the time the shopper changes its quantity:
		// removed in another tab, or the cart session expired. Without it,
		// get_product_subtotal() below receives null and WooCommerce fatals. (#1075)
		if ( empty( $cart_item ) || empty( $cart_item['data'] ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'This item is no longer in your cart.', 'essential-addons-for-elementor-lite' ),
				)
			);
		}

		$cart_item_quantity = !empty( $_POST['quantity']) ? absint( wp_unslash( $_POST['quantity'] ) ) :0;
		$cart_item_quantity = apply_filters( 'woocommerce_stock_amount_cart_item', 
		apply_filters( 'woocommerce_stock_amount', 
		preg_replace( 
			"/[^0-9\.]/", 
			'', 
			filter_var($cart_item_quantity, FILTER_SANITIZE_NUMBER_INT)
			) 
		), $cart_item_key );

		$passed_validation  = apply_filters( 'woocommerce_update_cart_validation', true, $cart_item_key, $cart_item, $cart_item_quantity );
		if ( $passed_validation ) {
			WC()->cart->set_quantity( $cart_item_key, $cart_item_quantity, true );
			wp_send_json_success(
                array(
                    'message' => __( 'Quantity updated successfully.', 'essential-addons-for-elementor-lite' ),
                    // 'cart_item_key' => $cart_item_key,
                    'cart_item_quantity' => $cart_item_quantity,
                    'cart_item_subtotal' => WC()->cart->get_product_subtotal( $cart_item['data'], $cart_item_quantity ),
                    'cart_subtotal' => WC()->cart->get_cart_subtotal(),
                    'cart_total' => WC()->cart->get_cart_total()
                )
            );
		} else {
    		wp_send_json_error(
                array(
                    'message' => __( 'Quantity update failed.', 'essential-addons-for-elementor-lite' ),
                )
            );
        }

		die();
	}

	public function change_add_woo_checkout_update_order_reviewto_cart_text( $add_to_cart_text ) {
		add_filter( 'woocommerce_product_add_to_cart_text', function ( $default ) use ( $add_to_cart_text ) {
			global $product;
			switch ( $product->get_type() ) {
				case 'external':
					return $add_to_cart_text[ 'add_to_cart_external_product_button_text' ];
					break;
				case 'grouped':
					return $add_to_cart_text[ 'add_to_cart_grouped_product_button_text' ];
					break;
				case 'simple':
					return $add_to_cart_text[ 'add_to_cart_simple_product_button_text' ];
					break;
				case 'variable':
					return $add_to_cart_text[ 'add_to_cart_variable_product_button_text' ];
					break;
				default:
					return $default;
			}
		} );
	}

	public function print_template_views(){
        $button_test = ( HelperClass::get_local_plugin_data( 'templately/templately.php' ) === false )?'Install Templately':'Activate Templately ';
        ?>
        <div id="eael-promo-temp-wrap" class="eael-promo-temp-wrap" style="display: none">
            <div class="eael-promo-temp-wrapper">
                <div class="eael-promo-temp">
                    <a href="#" class="eael-promo-temp__times">
                        <i class="eicon-close" aria-hidden="true" title="Close"></i>
                    </a>
                    <div class="eael-promo-temp--left">
                        <div class="eael-promo-temp__logo">
                            <img src="<?php echo esc_url( EAEL_PLUGIN_URL . 'assets/admin/images/templately/logo.svg' ); ?>" alt="">
                        </div>
                        <ul class="eael-promo-temp__feature__list">
                            <li><?php esc_html_e('6500+ Ready Templates','essential-addons-for-elementor-lite'); ?></li>
                            <li><?php esc_html_e('Supports Elementor & Gutenberg','essential-addons-for-elementor-lite'); ?></li>
                            <li><?php esc_html_e('Powering up 4,00,000+ Websites','essential-addons-for-elementor-lite'); ?></li>
                            <li><?php esc_html_e('Cloud Collaboration with Team','essential-addons-for-elementor-lite'); ?></li>
                            <li><?php esc_html_e('1-Click Full Site Import','essential-addons-for-elementor-lite'); ?></li>
                        </ul>
                        <form class="eael-promo-temp__form">
                            <label>
                                <input type="radio" value="install" class="eael-temp-promo-confirmation" name='eael-promo-temp__radio' checked>
                                <span><?php echo esc_html( $button_test ); ?></span>
                            </label>
                            <label>
                                <input type="radio" value="dnd" class="eael-temp-promo-confirmation" name='eael-promo-temp__radio'>
                                <span><?php esc_html_e('Don’t Show This Again','essential-addons-for-elementor-lite'); ?></span>
                            </label>
                        </form>

                        <?php if ( HelperClass::get_local_plugin_data( 'templately/templately.php' ) === false ) { ?>
                            <button class="wpdeveloper-plugin-installer" data-action="install"
                               data-slug="<?php echo 'templately'; ?>"><?php esc_html_e( 'Install Templately', 'essential-addons-for-elementor-lite' ); ?></button>
                        <?php } else { ?>
                            <?php if ( is_plugin_active( 'templately/templately.php' ) ) { ?>
                                <button class="wpdeveloper-plugin-installer"><?php esc_html_e( 'Activated Templately', 'essential-addons-for-elementor-lite' ); ?></button>
                            <?php } else { ?>
                                <button class="wpdeveloper-plugin-installer" data-action="activate"
                                   data-basename="<?php echo 'templately/templately.php'; ?>"><?php esc_html_e( 'Activate Templately', 'essential-addons-for-elementor-lite' ); ?></button>
                            <?php } ?>
                        <?php } ?>
                        <button class="eael-prmo-status-submit" style="display: none"><?php esc_html_e('Submit','essential-addons-for-elementor-lite') ?></button>
                    </div>
                    <div class="eael-promo-temp--right">
                        <img src="<?php echo esc_url( EAEL_PLUGIN_URL . 'assets/admin/images/templately/templates-edit.jpg' ); ?>" alt="">
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function templately_promo_status() {
        check_ajax_referer( 'essential-addons-elementor', 'security' );

        if(!current_user_can('manage_options')){
            wp_send_json_error(__('you are not allowed to do this action', 'essential-addons-for-elementor-lite'));
        }

        $status = update_option( 'eael_templately_promo_hide', true );
        if ( $status ) {
            wp_send_json_success();
        } else {
            wp_send_json_error();
        }
    }

	/**
	 * Retrieve product quick view data
     *
     * @return string
	 */


    /**
	 * return file path which are store in theme Template directory
	 * @param $file
	 */
	public function retrive_theme_path() {
		$current_theme = wp_get_theme();
		return sprintf(
			'%s/%s',
			$current_theme->theme_root,
			$current_theme->stylesheet
		);
	}

	/**
	 * @param string $tag
	 * @param string $function_to_remove
	 * @param int|string $priority
	 */
	public function eael_forcefully_remove_action( $tag, $function_to_remove, $priority ) {
		global $wp_filter;
		if (  isset( $wp_filter[ $tag ][ $priority ] ) &&  is_array( $wp_filter[ $tag ][ $priority ] ) ) {
			foreach ( $wp_filter[ $tag ][ $priority ] as $callback_function => $registration ) {
				if ( strlen( $callback_function ) > 32 && strpos( $callback_function, $function_to_remove, 32 ) !== false || $callback_function === $function_to_remove ) {
					remove_action( $tag, $callback_function, $priority );
					break;
				}
			}
		}
	}

	/**
	 * Tell WPML where our widgets keep a dynamic popup id, so a translated page
	 * opens the translated popup instead of the original one.
	 *
	 * WPML converts the ids in Elementor's own dynamic links, but not in a
	 * custom widget's link control. Each converter is
	 * [ widget matcher, path to the dynamic setting, dynamic tag name, id key ],
	 * the format WPML documents for this filter.
	 *
	 * @param array $converters WPML's converters.
	 *
	 * @return array
	 */
	public function eael_wpml_dynamic_id_converters( $converters ) {
		if ( ! class_exists( '\WPML\FP\Relation' ) || ! class_exists( '\WPML\FP\Obj' ) ) {
			return $converters;
		}

		$converters   = (array) $converters;
		$converters[] = [
			\WPML\FP\Relation::propEq( 'widgetType', 'eael-creative-button' ),
			\WPML\FP\Obj::lensPath( [ 'settings', '__dynamic__', 'creative_button_link_url' ] ),
			'popup',
			'popup',
		];

		return $converters;
	}

	/**
	 * eael_wpml_template_translation
	 *
	 * Resolve an Elementor template/library id to its translation in the current
	 * language. Works for both WPML and Polylang:
	 *  - WPML auto-registers elementor_library and answers wpml_object_id.
	 *  - Polylang does NOT register elementor_library as translatable by default, so
	 *    its wpml_object_id compat filter would return the id unchanged. We therefore
	 *    resolve via pll_get_post(), which honours the translation group directly.
	 *
	 * @param $id
	 * @return mixed|void
	 */
    public function eael_wpml_template_translation($id){
	    $postType = get_post_type( $id );
	    if ( 'elementor_library' !== $postType ) {
		    return $id;
	    }

	    // Never remap the Site Kit. Its global colors, fonts and V4 variables are
	    // site-wide and live only on the original kit — WPML skips kits on this same
	    // hook for that reason. Swapping in a translated kit loads its post-{id}.css,
	    // which lacks the variables (never copied) and holds a stale copy of the
	    // globals, so every var(--e-global-*) in the translated page goes unresolved.
	    if ( 'kit' === get_post_meta( $id, '_elementor_template_type', true ) ) {
		    return $id;
	    }

	    // Never remap a document that is being edited rather than displayed — the
	    // editor save, its render round-trips, the editor page and its preview. See
	    // eael_is_elementor_editor_context() for why.
	    if ( self::eael_is_elementor_editor_context( $id ) ) {
		    return $id;
	    }

	    // Never remap while Elementor Pro is fetching the document for its own
	    // theme-builder bookkeeping rather than to render it. See
	    // eael_is_theme_builder_conditions_context() for why this is required.
	    if ( $this->eael_is_theme_builder_conditions_context() ) {
		    return $id;
	    }

   		// Never remap while Elementor Pro is reading or rebuilding its theme-builder
	    // display conditions. Conditions_Cache::regenerate() looks a document up by id
	    // purely to read its _elementor_conditions meta; handing it a translation
	    // returns a document that carries no conditions of its own, so get_meta()
	    // yields '' and Conditions_Cache::add() throws "Argument #2 ($conditions) must
	    // be of type array, string given" — which surfaces as a critical error and
	    // aborts every condition save on the site. The same remap in the save path
	    // would otherwise write the condition onto the translation instead of the
	    // template the user actually opened.
	    if ( self::eael_is_conditions_cache_context() ) {
		    return $id;
	    }

	    // Polylang path (independent of the translatable-post-type setting).
	    if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		    $lang = pll_current_language();
		    if ( $lang ) {
			    $translated = pll_get_post( $id, $lang );
			    // pll_get_post returns false when no translation exists for $lang;
			    // keep the original id in that case. Only swap to a translation that is
			    // itself a *published* elementor_library — otherwise this hook (bound to
			    // elementor/documents/get/post_id) would remap the id downstream of the
			    // widget's own publish re-check and render a draft/private template to
			    // anonymous visitors.
			    if ( $translated && HelperClass::is_elementor_publish_template( $translated )
			         && ! $this->eael_remap_drops_conditions( $id, $translated ) ) {
				    return $translated;
			    }
		    }
		    return $id;
	    }

	    // WPML path.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	    $translated = apply_filters( 'wpml_object_id', $id, $postType, true );

	    if ( $translated && (int) $translated !== (int) $id ) {
		    // Same guard for WPML: never remap to a non-published template.
		    if ( ! HelperClass::is_elementor_publish_template( $translated ) ) {
			    return $id;
		    }

		    if ( $this->eael_remap_drops_conditions( $id, $translated ) ) {
			    return $id;
		    }
	    }

	    return $translated;
    }

	/**
	 * Is this document lookup part of editing it rather than displaying it?
	 *
	 * Elementor resolves a document through `elementor/documents/get/post_id`
	 * before it writes: `Documents_Manager::ajax_save()` looks up the id the
	 * editor sent and saves into whatever comes back. The same lookup opens the
	 * editor and renders the edited document in its preview. Remapping there does
	 * not translate anything for a visitor — it swaps the document being edited,
	 * so Publish writes the elements and title into the translation and leaves
	 * the template the user opened untouched (#910). The language behind that
	 * remap is not the editor's either: on admin-ajax.php Polylang reads it from
	 * a cookie shared by every tab.
	 *
	 * Deny-list, like the conditions guards below, so every display context EA
	 * already translates in (front-end pages, AJAX-loaded content) keeps working.
	 *
	 * @since 6.8.4
	 *
	 * @param int $id Document id being resolved.
	 *
	 * @return bool
	 */
	public static function eael_is_elementor_editor_context( $id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only request routing checks; nothing is processed or stored.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		// Editor round-trips: save, autosave, discard, document config, widget renders.
		if ( wp_doing_ajax() && 'elementor_ajax' === $action ) {
			return true;
		}

		// The editor page itself (post.php?action=elementor).
		if ( is_admin() && 'elementor' === $action ) {
			return true;
		}

		// The preview frame rendering the document being edited. Templates embedded
		// in it are other ids and still resolve to the current language.
		if ( isset( $_GET['elementor-preview'] ) && absint( $_GET['elementor-preview'] ) === absint( $id ) ) {
			return true;
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// Elementor's own REST routes, which load a document in order to change it.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST && isset( $GLOBALS['wp'] ) && ! empty( $GLOBALS['wp']->query_vars['rest_route'] ) ) {
			if ( 0 === strpos( ltrim( (string) $GLOBALS['wp']->query_vars['rest_route'], '/' ), 'elementor/' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Is the current call coming from Elementor Pro's theme-builder display conditions?
	 *
	 * Mirrors the calling-context gate WPML applies in
	 * WPML_Elementor_Translate_IDs::should_translate_template(), but as a narrow
	 * deny-list so every rendering context EA already translates in keeps working.
	 *
	 * @since 6.7.2
	 *
	 * @return bool
	 */
	public static function eael_is_conditions_cache_context() {
		$deny = [
			'elementorpro\modules\themebuilder\classes\conditions_cache::regenerate',
			'elementorpro\modules\themebuilder\classes\conditions_manager::save_conditions',
		];

		$trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 20 ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace

		foreach ( $trace as $frame ) {
			if ( empty( $frame['function'] ) || empty( $frame['class'] ) ) {
				continue;
			}

			if ( in_array( strtolower( $frame['class'] . '::' . $frame['function'] ), $deny, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Is this filter running inside Elementor Pro's theme-builder conditions
	 * machinery rather than a render?
	 *
	 * `Conditions_Cache::regenerate()` fetches every theme-builder document by id
	 * purely to read its `_elementor_conditions` meta. If we hand it a translated
	 * document instead of the one it asked for, that document carries no
	 * conditions meta of its own, `$document->get_meta()` returns an empty string
	 * and `Conditions_Cache::add( int $post_id, array $conditions )` fatals with
	 * "Argument #2 ($conditions) must be of type array, string given" — which
	 * aborts the save and returns HTTP 500 from admin-ajax.php, making display
	 * conditions unsaveable site-wide.
	 *
	 * WPML solves the same problem the same way, by inspecting the call stack in
	 * `WPML_Elementor_Translate_IDs::should_translate_template()`. We mirror that.
	 *
	 * Deliberately NOT gated on is_admin(): the conditions cache is also
	 * regenerated lazily on the front end when it is empty (first pageview after
	 * a cache flush), and the same fatal would take down the front end there.
	 *
	 * Matched on class name AND file path so the guard survives Elementor Pro
	 * namespace refactors.
	 *
	 * @since 6.7.2
	 * @return bool
	 */
	public function eael_is_theme_builder_conditions_context() {
		// Cheap check first — the theme-builder conditions save request itself.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_REQUEST['action'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$action = sanitize_key( wp_unslash( $_REQUEST['action'] ) );
			if ( false !== strpos( $action, 'theme_builder' ) || false !== strpos( $action, 'save_conditions' ) ) {
				return true;
			}
		}

		$frames = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 20 ); // phpcs:ignore PHPCompatibility.FunctionUse.ArgumentFunctionsReportCurrentValue.NeedsInspection, WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Detects an Elementor Pro Theme Builder conditions call, which exposes no public signal.

		foreach ( $frames as $frame ) {
			if ( ! empty( $frame['class'] ) && false !== stripos( $frame['class'], 'ThemeBuilder\\Classes\\Conditions' ) ) {
				return true;
			}

			if ( ! empty( $frame['file'] ) ) {
				$file = str_replace( '\\', '/', $frame['file'] );
				if ( false !== stripos( $file, 'theme-builder/classes/conditions' ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Would swapping $id for $translated lose the document's display conditions?
	 *
	 * Defence in depth behind eael_is_theme_builder_conditions_context(): any
	 * caller that reads `_elementor_conditions` off the document we return must
	 * never be handed a translation that has no conditions of its own, because
	 * Elementor Pro type-hints that meta as an array.
	 *
	 * @since 6.7.2
	 *
	 * @param int $id         Requested document id.
	 * @param int $translated Candidate translation id.
	 * @return bool
	 */
	protected function eael_remap_drops_conditions( $id, $translated ) {
		$original = get_post_meta( $id, '_elementor_conditions', true );
		if ( ! is_array( $original ) || empty( $original ) ) {
			return false;
		}

		return ! is_array( get_post_meta( $translated, '_elementor_conditions', true ) );
	}

	/**
	 * Register Elementor's template library as translatable in Polylang.
	 *
	 * Polylang ships no Elementor integration, so elementor_library is not
	 * translatable out of the box — which means saved templates embedded in EA
	 * widgets cannot be mapped to the current language. Opt the post type in so the
	 * translation group (and Polylang's own UI) works for these templates.
	 *
	 * Hooked to: pll_get_post_types
	 *
	 * @param array $post_types
	 * @param bool  $is_settings
	 * @return array
	 */
	public function eael_pll_translate_elementor_library( $post_types, $is_settings = false ) {
		$post_types['elementor_library'] = 'elementor_library';
		return $post_types;
	}

	/**
	 * eael_sanitize_template_param
     * Removes special characters that are illegal in filenames
     *
	 * @param array $template_info
	 *
     * @access public
	 * @return array
     * @since 5.0.4
	 */
    public function eael_sanitize_template_param( $template_info ){
	    $template_info = array_map( 'sanitize_text_field', $template_info );
	    return array_map( 'sanitize_file_name', $template_info );
    }

	/**
	 * sanitize_taxonomy_data
     * Sanitize all value for tax query
     *
	 * @param array $tax_list taxonomy param list
	 *
     * @access protected
	 * @return array|array[]|string[]
	 * @since 5.0.4
	 */
    public function sanitize_taxonomy_data( $tax_list ){
	    return array_map( function ( $param ) {
		    return is_array( $param ) ? array_map( 'sanitize_text_field', $param ) : sanitize_text_field( $param );
	    }, $tax_list );
    }

	/**
	 * eael_clear_widget_cache_data
     * Remove cache from transient which contains widget data
     *
     * @access public
     * @return array
     * @since 5.0.7
	 */
	public function eael_clear_widget_cache_data() {
		global $wpdb;

		check_ajax_referer( 'essential-addons-elementor', 'security' );

		$ac_name     = ! empty( $_POST['ac_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ac_name'] ) ) : '';
		$hastag      = ! empty( $_POST['hastag'] ) ? sanitize_text_field( wp_unslash( $_POST['hastag'] ) ) : '';
		$c_key       = ! empty( $_POST['c_key'] ) ? sanitize_text_field( wp_unslash( $_POST['c_key'] ) ) : '';
		$c_secret    = ! empty( $_POST['c_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['c_secret'] ) ) : '';
		$widget_id   = ! empty( $_POST['widget_id'] ) ? sanitize_text_field( wp_unslash( $_POST['widget_id'] ) ) : '';
		$permalink   = ! empty( $_POST['page_permalink'] ) ?  sanitize_text_field( wp_unslash( $_POST['page_permalink'] ) ) : '';
        $page_id     = url_to_postid($permalink);

        // The nonce checked above is minted by eael_get_token, which is handed out to anyone
        // (logged in or not), so it proves nothing about the caller. Require edit rights:
        // the only legitimate trigger is the "Clear" button inside the Elementor editor panel,
        // whose users can always edit the page. Without this, any logged-in user (even a
        // Subscriber) could force-clear a widget's cache repeatedly as a minor DoS.
        if ( $page_id ? ! current_user_can( 'edit_post', $page_id ) : ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( [ 'message' => __( 'You are not allowed to clear this cache.', 'essential-addons-for-elementor-lite' ) ], 403 );
        }

        $settings = $this->eael_get_widget_settings($page_id, $widget_id);
        $twitter_v2 = ! empty( $settings['eael_twitter_api_v2'] ) && 'yes' === $settings['eael_twitter_api_v2'] ? true : false;

		$key_pattern = '_transient_' . $ac_name . '%' . md5( $hastag . $c_key . $c_secret ) . '_tf_cache';
        
        if( $twitter_v2 ){
            $bearer_token = $settings['eael_twitter_feed_bearer_token'];
            $key_pattern = '_transient_' . $ac_name . '%' . md5( $hastag . $c_key . $c_secret . $bearer_token ) . '_tf_cache';
        }

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results( $wpdb->prepare(
			"SELECT `option_name` AS `name`
			FROM {$wpdb->options}
			WHERE `option_name` LIKE %s
			ORDER BY `option_name`",
			$key_pattern
		) );

		foreach ( $results as $transient ) {
			$cache_key = substr( $transient->name, 11 );
			delete_transient( $cache_key );
		}

		wp_send_json_success();
	}

	/**
	 * remove_admin_notice
	 *
	 *
	 * @return void
	 */
	public function remove_admin_notice() {
		$current_screen = get_current_screen();
		if ( $current_screen->id == 'toplevel_page_eael-settings' ) {

			remove_all_actions( 'user_admin_notices' );
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
			remove_all_actions( 'network_admin_notices' );

            // To showing notice in EA settings page we have to use 'eael_admin_notices' action hook
			add_action( 'admin_notices', function () {
				do_action( 'eael_admin_notices' );
			} );
		}
	}

	/**
	 * eael_show_admin_menu_notice
     *
     * Update flag if user visit Essential Addons setting page only first time
     * @return void
     * @since 5.1.0
	 */
	public function eael_show_admin_menu_notice() {
		if ( get_option( 'eael_admin_menu_notice' ) < self::EAEL_ADMIN_MENU_FLAG ) {
            update_option( 'eael_admin_menu_notice',self::EAEL_ADMIN_MENU_FLAG,'no' );
		}
	}

	/**
	 * Checking that is actually elementor activated and works
     *
	 * @return bool
	 */
	public function is_activate_elementor() {
		return defined( 'ELEMENTOR_VERSION' ) && class_exists( 'Elementor\Plugin' );
	}

	public function eael_post_view_count() {
        $post_types = HelperClass::get_post_types();
        unset( $post_types['give_forms'] );

        $post_types = apply_filters( 'eael_post_view_count_post_types', $post_types, HelperClass::get_post_types() );
        
		if ( ! empty( $post_types ) && is_singular( array_keys( $post_types ) ) ) {
			$post_id    = get_the_ID();
			$view_count = absint( get_post_meta( $post_id, '_eael_post_view_count', true ) );
			update_post_meta( $post_id, '_eael_post_view_count', ++ $view_count );
		}
	}

   // Add background control for Liquid Glass Effects.
	public function eael_wd_liquid_glass_effect_bg_color_effect( $obj, $effect, $default_bg_color, $selector ) {
		$obj->add_control(
			'eael_wd_liquid_glass_effect_bg_color_' . $effect,
			[
					'label'     => esc_html__( 'Background Color', 'essential-addons-for-elementor-lite' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $default_bg_color,
					'selectors' => [
						'{{WRAPPER}}.eael_wd_liquid_glass-'.$effect .' ' . $selector => 'background-color: {{VALUE}}',
					],
					'condition' => [
						'eael_wd_liquid_glass_effect_switch' => 'yes',
						'eael_wd_liquid_glass_effect'        => $effect,
					],
			]
		);
	}

   //Add backdrop filter control for liquid glass effect.
	public function eael_wd_liquid_glass_effect_backdrop_filter_effect( $obj, $effect, $default_size, $selector ) {
		$selectors = in_array($effect, ['effect4','effect5','effect6'], true)
			? [ "{{WRAPPER}}.eael_wd_liquid_glass-{$effect} {$selector}::before" => 'backdrop-filter: blur({{SIZE}}px)' ]
			: [ "{{WRAPPER}}.eael_wd_liquid_glass-{$effect} {$selector}" => 'backdrop-filter: blur({{SIZE}}px)' ];

		$obj->add_control(
			'eael_wd_liquid_glass_effect_backdrop_filter_' . $effect,
			[
					'label' => esc_html__( 'Backdrop Filter', 'essential-addons-for-elementor-lite' ),
					'type'  => Controls_Manager::SLIDER,
					'range' => [
						'px' => [
							'min'  => 0,
							'max'  => 50,
							'step' => 1,
						],
					],
					'default' => [
						'size' => $default_size,
					],
					'selectors' => $selectors,
					'condition' => [
						'eael_wd_liquid_glass_effect_switch' => 'yes',
						'eael_wd_liquid_glass_effect' => $effect,
					],
			]
		);
	}

	// Add background color control for liquid glass effect flip box rear.
	public function eael_wd_liquid_glass_effect_bg_color_effect_rear( $obj, $effect, $default_bg_color, $selector ) {
		$obj->add_control(
			'eael_wd_liquid_glass_effect_bg_color_rear_' . $effect,
			[
					'label'     => esc_html__( 'Background Color', 'essential-addons-for-elementor-lite' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $default_bg_color,
					'selectors' => [
						'{{WRAPPER}}.eael_wd_liquid_glass_rear-'.$effect .' ' . $selector => 'background-color: {{VALUE}}',
					],
					'condition' => [
						'eael_wd_liquid_glass_effect_switch_rear' => 'yes',
						'eael_wd_liquid_glass_effect_rear'        => $effect,
					],
			]
		);
	}

	// Add backdrop filter control for liquid glass effect flip box rear.
	public function eael_wd_liquid_glass_effect_backdrop_filter_effect_rear( $obj, $effect, $default_size, $selector ) {
		$selectors = in_array($effect, ['effect4','effect5','effect6'], true)
			? [ "{{WRAPPER}}.eael_wd_liquid_glass_rear-{$effect} {$selector}::before" => 'backdrop-filter: blur({{SIZE}}px)' ]
			: [ "{{WRAPPER}}.eael_wd_liquid_glass_rear-{$effect} {$selector}" => 'backdrop-filter: blur({{SIZE}}px)' ];
		$obj->add_control(
			'eael_wd_liquid_glass_effect_backdrop_filter_rear_' . $effect,
			[
					'label' => esc_html__( 'Backdrop Filter', 'essential-addons-for-elementor-lite' ),
					'type'  => Controls_Manager::SLIDER,
					'range' => [
						'px' => [
							'min'  => 0,
							'max'  => 50,
							'step' => 1,
						],
					],
					'default' => [
						'size' => $default_size,
					],
					'selectors' => $selectors,
					'condition' => [
						'eael_wd_liquid_glass_effect_switch_rear' => 'yes',
						'eael_wd_liquid_glass_effect_rear' => $effect,
					],
			]
		);
	}

   //Add border effect for Liquid Glass Effects
	public function eael_wd_liquid_glass_border_effect( $obj, $effect, $default_color, $selector, $condition ) {
		$obj->add_group_control(
		Group_Control_Border::get_type(),
		[
			'name'      => 'eael_wd_liquid_glass_border_'.$effect,
			'fields_options' => [
				'border' => [
					'default' => 'solid',
				],
				'width' => [
					'default' => [
						'top'      => '1',
						'right'    => '1',
						'bottom'   => '1',
						'left'     => '1',
						'isLinked' =>  false,
					],
				],
				'color' => [
					'default' => $default_color,
				],
			],
			'selector'  => '{{WRAPPER}}.eael_wd_liquid_glass_shadow-'.$effect .' '.$selector,
			'condition' => [
				'eael_wd_liquid_glass_effect_switch' => 'yes',
				'eael_wd_liquid_glass_shadow_effect' => $effect,
				'eael_wd_liquid_glass_effect'        => $condition,
			],
		]
	);
	}

    // Add border radius effect for Liquid Glass Effects
	public function eael_wd_liquid_glass_border_radius_effect( $obj, $effect, $selector, $default_radius, $condition ) {
		$obj->add_control(
		'eael_wd_liquid_glass_border_radius_'.$effect,
		[
			'label'      => esc_html__( 'Border Radius', 'essential-addons-for-elementor-lite' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'rem', 'custom' ],
			'default' => $default_radius,
			'selectors'  => [
				'{{WRAPPER}}.eael_wd_liquid_glass_shadow-'.$effect.' '.$selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
			'condition' => [
				'eael_wd_liquid_glass_effect_switch' => 'yes',
				'eael_wd_liquid_glass_shadow_effect' => $effect,
				'eael_wd_liquid_glass_effect'        => $condition,
			],
		]
	);
	}

    // Add shadow effect for Liquid Glass Effects
	public function eael_wd_liquid_glass_shadow_effect( $obj, $effect, $selector, $default_shadow, $condition ) {
		$obj->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
					'name'      => 'eael_wd_liquid_glass_shadow_' . $effect,
					'fields_options'     => [
						'box_shadow_type' => [ 'default' => 'yes' ],
						'box_shadow'      => [
							'default' => $default_shadow,
						],
					],
					'selector'  => '{{WRAPPER}}.eael_wd_liquid_glass_shadow-'.$effect.' ' . $selector,
					'condition' => [
						'eael_wd_liquid_glass_effect_switch'  => 'yes',
						'eael_wd_liquid_glass_shadow_effect' => $effect,
						'eael_wd_liquid_glass_effect'        => $condition,
					],
			]
		);
	}
	
}


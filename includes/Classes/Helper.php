<?php

namespace Essential_Addons_Elementor\Classes;

use Elementor\Utils;

if (!defined('ABSPATH')) {
    exit;
} // Exit if accessed directly

use \Elementor\Controls_Manager;
use Elementor\Control_Media;
use Elementor\Icons_Manager;
use Elementor\Plugin;

class Helper
{


	const EAEL_ALLOWED_HTML_TAGS = [
		'article',
		'aside',
		'details',
		'dialog',
		'div',
		'figcaption',
		'figure',
		'footer',
		'h1',
		'h2',
		'h3',
		'h4',
		'h5',
		'h6',
		'header',
		'hgroup',
		'main',
		'nav',
		'p',
		'section',
		'span',
		'summary',
	];

    /**
     * It stores all faqs data for all ea elements
     * @since 5.1.9
     */
    public static $eael_advanced_accordion_faq = [];
    
    /**
     * Returns all the faqs in one instance
     *
     * @since 5.1.9
     * @return array
     */
    public static function get_eael_advanced_accordion_faq(){
        $json = [];
        if( count( self::$eael_advanced_accordion_faq ) ) {
            $json = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => self::$eael_advanced_accordion_faq,
            ];
        }
        
        return $json;
    }

    /**
     * Adds faq to the faq list
     * @since 5.1.9
     * @param array $faq single faq data - question and answer
     */
    public static function set_eael_advanced_accordion_faq( $faq ){
        return self::$eael_advanced_accordion_faq[] = $faq;
    }

    /**
     * Include a file with variables
     *
     * @param $file_path
     * @param $variables
     *
     * @return string
     * @since  4.2.2
     */
    public static function include_with_variable( $file_path, $variables = [])
    {
        if (file_exists($file_path)) {
            extract($variables);

            ob_start();

            include $file_path;

            return ob_get_clean();
        }

        return '';
    }

    /**
     * check EAEL extension can load this page or post
     *
     * @param $id  page or post id
     *
     * @return bool
     * @since  4.0.4
     */
    public static function prevent_extension_loading($post_id)
    {
        $template_name = get_post_meta($post_id, '_elementor_template_type', true);
        $template_list = [
            'header',
            'footer',
            'single',
            'post',
            'page',
            // 'archive',
            'search-results',
            'error-404',
            // 'product',
            // 'product-archive',
            'section',
        ];

        return in_array($template_name, $template_list);
    }

	public static function str_to_css_id( $str ) {
		$str = strtolower( $str );

		//Make alphanumeric (removes all other characters)
		$str = preg_replace( "/[^a-z0-9_\s-]/", "", $str );

		//Clean up multiple dashes or whitespaces
		$str = preg_replace( "/[\s-]+/", " ", $str );

		//Convert whitespaces and underscore to dash
		$str = preg_replace( "/[\s_]/", "-", $str );

		return $str;
	}

	/**
	 * Reduce an Elementor element ID to the characters a CSS class or selector needs.
	 *
	 * Element IDs are stored as-is and can hold any characters. Use this whenever an ID
	 * becomes part of a class name or a selector that front-end JS hands to a library.
	 *
	 * @param string $id Element ID.
	 *
	 * @return string The ID with everything except A-Z, a-z, 0-9, "_" and "-" removed.
	 */
	public static function sanitize_element_id( $id ) {
		return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $id );
	}

    public static function fix_old_query($settings)
    {
        $update_query = false;

        foreach ($settings as $key => $value) {
            if (strpos($key, 'eaeposts_') !== false) {
                $settings[str_replace('eaeposts_', '', $key)] = $value;
                $update_query = true;
            }
        }

        if ($update_query) {
            global $wpdb;

            $post_id = get_the_ID();
            $data = get_post_meta($post_id, '_elementor_data', true);
            $data = str_replace('eaeposts_', '', $data);

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->update(
                $wpdb->postmeta,
                [
                    'meta_value' => $data,
                ],
                [
                    'post_id' => $post_id,
                    'meta_key' => '_elementor_data',
                ]
            );
        }

        return $settings;
    }

    /**
     * Filter product query args by the current MultiVendorX (5.0+) store.
     *
     * MultiVendorX 5.0 replaced the legacy vendor taxonomy archive with a virtual
     * store page and links products to stores via the `multivendorx_store_id`
     * post meta. When a product widget renders on a store page, limit the query
     * to that store's products so each seller's page shows only their items.
     *
     * @since 6.7.0
     * @param array $args WP_Query arguments.
     * @return array
     */
    public static function eael_multivendorx_store_query_args( $args ) {
        if ( ! function_exists( 'MultiVendorX' ) || ! class_exists( '\MultiVendorX\Store\Store' ) ) {
            return $args;
        }

        $store_query_var = 'store';
        if ( is_callable( [ MultiVendorX()->setting, 'get_setting' ] ) ) {
            $store_query_var = MultiVendorX()->setting->get_setting( 'store_url', 'store' ) ?: 'store';
        }

        $store_slug = get_query_var( $store_query_var );
        if ( empty( $store_slug ) || ! is_string( $store_slug ) ) {
            return $args;
        }

        $store = \MultiVendorX\Store\Store::get_store( $store_slug, 'slug' );
        if ( empty( $store ) || ! $store->get_id() ) {
            return $args;
        }

        $store_id_meta_key = defined( '\MultiVendorX\Utill::POST_META_SETTINGS' ) && ! empty( \MultiVendorX\Utill::POST_META_SETTINGS['store_id'] )
            ? \MultiVendorX\Utill::POST_META_SETTINGS['store_id']
            : 'multivendorx_store_id';

        if ( ! isset( $args['meta_query'] ) || ! is_array( $args['meta_query'] ) ) {
            $args['meta_query'] = [ 'relation' => 'AND' ];
        }

        $args['meta_query'][] = [
            'key'   => $store_id_meta_key,
            'value' => $store->get_id(),
        ];

        return apply_filters( 'eael/multivendorx/store_query_args', $args, $store );
    }

    public static function get_query_args($settings = [], $post_type = 'post')
    {
	    $settings = wp_parse_args( $settings, [
		    'post_type'      => $post_type,
		    'posts_ids'      => [],
		    'orderby'        => 'date',
		    'order'          => 'desc',
		    'posts_per_page' => 3,
		    'offset'         => 0,
		    'post__not_in'   => [],
	    ] );

	    // An empty Posts Per Page field makes WP_Query fall back to the site's
	    // "Blog pages show at most" value. Resolve it here, so the page count and
	    // the Load More offset use the same number as the query (#1082).
	    if ( empty( $settings['posts_per_page'] ) ) {
		    $settings['posts_per_page'] = (int) get_option( 'posts_per_page' );
	    }

	    $args = [
		    'orderby'             => $settings['orderby'],
		    'order'               => $settings['order'],
		    'ignore_sticky_posts' => 1,
		    'post_status'         => 'publish',
		    'posts_per_page'      => $settings['posts_per_page'],
		    'offset'              => $settings['offset'],
	    ];

	    if ( 'by_id' === $settings['post_type'] ) {
		    $args['post_type'] = 'any';
		    $args['post__in']  = empty( $settings['posts_ids'] ) ? [ 0 ] : $settings['posts_ids'];
	    } else {
		    $args['post_type'] = $settings['post_type'];
		    $args['tax_query'] = [];

		    $taxonomies = get_object_taxonomies( $settings['post_type'], 'objects' );

		    foreach ( $taxonomies as $object ) {
			    $setting_key = $object->name . '_ids';

			    if ( ! empty( $settings[ $setting_key ] ) ) {
				    $args['tax_query'][] = [
					    'taxonomy' => $object->name,
					    'field'    => 'term_id',
					    'terms'    => $settings[ $setting_key ],
				    ];
			    }
		    }

		    if ( ! empty( $args['tax_query'] ) ) {
			    $args['tax_query']['relation'] = isset( $settings['tax_query_relation'] ) ? $settings['tax_query_relation'] : 'AND';
		    }
	    }

	    if ( $args['orderby'] === 'most_viewed' ) {
		    $args['orderby']  = 'meta_value_num';
		    $args['meta_key'] = '_eael_post_view_count';
	    }

	    // Handle custom field sorting
	    if ( $args['orderby'] === 'meta_value' && ! empty( $settings['meta_key'] ) ) {
		    $args['meta_key'] = sanitize_text_field( $settings['meta_key'] );

		    // Set the appropriate orderby based on meta_type
		    $meta_type = ! empty( $settings['meta_type'] ) ? $settings['meta_type'] : 'CHAR';

		    switch ( $meta_type ) {
			    case 'NUMERIC':
				    $args['orderby'] = 'meta_value_num';
				    break;
			    case 'DATE':
			    case 'DATETIME':
				    $args['orderby'] = 'meta_value';
				    $args['meta_type'] = $meta_type;
				    break;
			    case 'CHAR':
			    default:
				    $args['orderby'] = 'meta_value';
				    $args['meta_type'] = 'CHAR';
				    break;
		    }
	    }

        if ( ! empty( $settings['posts_by_current_user'] ) && 'yes' === $settings['posts_by_current_user'] ) {
		    $args['author__in'] = [ get_current_user_id() ];
	    } elseif ( ! empty( $settings['authors'] ) ) {
		    $args['author__in'] = $settings['authors'];
	    }

	    if ( ! empty( $settings['post__not_in'] ) ) {
		    $args['post__not_in'] = $settings['post__not_in'];
	    }

        if( 'product' === $post_type && function_exists('whols_lite') ){
            $args['meta_query'] = array_filter( apply_filters( 'woocommerce_product_query_meta_query', $args['meta_query'], new \WC_Query() ) );
        }

	    // Polylang: pin the query to the language of the page/document the widget is
	    // on, instead of the ambient (cookie / last-page-load) current language. In
	    // the editor the ambient language flips on every page load, which made the
	    // Post Grid show the wrong language's posts. Skip manual ("by_id") selections
	    // and post types Polylang isn't translating.
	    if ( function_exists( 'pll_get_post_language' ) && 'by_id' !== $settings['post_type'] ) {
		    $eael_is_translated = ! function_exists( 'pll_is_translated_post_type' );
		    if ( ! $eael_is_translated ) {
			    foreach ( (array) $args['post_type'] as $eael_pt ) {
				    if ( 'any' !== $eael_pt && pll_is_translated_post_type( $eael_pt ) ) {
					    $eael_is_translated = true;
					    break;
				    }
			    }
		    }

		    if ( $eael_is_translated ) {
			    $eael_lang = self::eael_get_current_language();
			    // Allow integrators to override the pinned language.
			    $eael_lang = apply_filters( 'eael/post_grid/query_lang', $eael_lang, $settings, $args );
			    if ( ! empty( $eael_lang ) ) {
				    $args['lang'] = $eael_lang;
			    }
		    }
	    }

        return $args;
    }

	/**
	 * Resolve the Polylang language slug a widget's query/content should be pinned
	 * to.
	 *
	 * The Elementor editor (and admin-ajax) "current language" is ambient global
	 * state driven by the pll_language cookie, which flips on every page load. That
	 * made the Post Grid and template widgets follow the last-loaded language rather
	 * than the language of the page the widget actually lives on. We instead derive
	 * the language from the current document/page id so it is deterministic.
	 *
	 * @param int $post_id Optional page/post id to read the language from.
	 *
	 * @return string Language slug, or '' when Polylang is inactive/undeterminable.
	 */
	public static function eael_get_current_language( $post_id = 0 ) {
		if ( ! function_exists( 'pll_get_post_language' ) ) {
			return '';
		}

		if ( ! $post_id && class_exists( '\Elementor\Plugin' ) ) {
			$document = \Elementor\Plugin::$instance->documents->get_current();
			if ( $document ) {
				$post_id = $document->get_main_id();
			}
		}

		if ( ! $post_id ) {
			$post_id = get_the_ID();
		}

		$lang = $post_id ? pll_get_post_language( $post_id ) : '';

		if ( ! $lang && function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language();
		}

		return $lang ? $lang : '';
	}

	/**
	 * Build a language-specific cache-key suffix so translated pages that share a
	 * widget id (e.g. created via Polylang "copy content") don't collide in the
	 * Post Grid transients.
	 *
	 * @param int $post_id Optional page/post id to read the language from.
	 *
	 * @return string e.g. "_lang_es", or '' when no language is resolved.
	 */
	public static function eael_lang_suffix( $post_id = 0 ) {
		$lang = self::eael_get_current_language( $post_id );

		return $lang ? '_lang_' . sanitize_key( $lang ) : '';
	}

    /**
     * Go Premium
     *
     */
    public static function go_premium($wb)
    {
        $wb->start_controls_section(
            'eael_section_pro',
            [
                'label' => __('Go Premium for More Features', 'essential-addons-for-elementor-lite'),
            ]
        );

        $wb->add_control(
            'eael_control_get_pro',
            [
                'label' => __('Unlock more possibilities', 'essential-addons-for-elementor-lite'),
                'type' => Controls_Manager::CHOOSE,
                'options' => [
                    '1' => [
                        'title' => '',
                        'icon' => 'fa fa-unlock-alt',
                    ],
                ],
                'default' => '1',
                'description' => '<span class="pro-feature"> Get the  <a href="https://wpdeveloper.com/upgrade/ea-pro" target="_blank">Pro version</a> for more stunning elements and customization options.</span>',
            ]
        );

        $wb->end_controls_section();
    }

    /**
     * Get All POst Types
     * @return array
     */
    public static function get_post_types()
    {
        $post_types = get_post_types(['public' => true, 'show_in_nav_menus' => true], 'objects');
        $post_types = wp_list_pluck($post_types, 'label', 'name');

        return array_diff_key($post_types, ['elementor_library', 'attachment']);
    }


    /**
     * Get All POst Types
     * @todo should be removed on future version
     * @return array
     */
    public static function get_allowed_post_types()
    {
        return self::get_post_types();
    }

    /**
     * Get all types of post.
     *
     * @param  string  $post_type
     *
     * @return array
     */
    public static function get_post_list($post_type = 'any')
    {
        return self::get_query_post_list($post_type);
    }

    /**
     * POst Orderby Options
     *
     * @return array
     */
    public static function get_post_orderby_options()
    {
	    $orderby = array(
		    'ID'            => __( 'Post ID', 'essential-addons-for-elementor-lite' ),
		    'author'        => __( 'Post Author', 'essential-addons-for-elementor-lite' ),
		    'title'         => __( 'Title', 'essential-addons-for-elementor-lite' ),
		    'date'          => __( 'Date', 'essential-addons-for-elementor-lite' ),
		    'modified'      => __( 'Last Modified Date', 'essential-addons-for-elementor-lite' ),
		    'parent'        => __( 'Parent Id', 'essential-addons-for-elementor-lite' ),
		    'rand'          => __( 'Random', 'essential-addons-for-elementor-lite' ),
		    'comment_count' => __( 'Comment Count', 'essential-addons-for-elementor-lite' ),
		    'most_viewed'   => __( 'Most Viewed', 'essential-addons-for-elementor-lite' ),
		    'menu_order'    => __( 'Menu Order', 'essential-addons-for-elementor-lite' ),
		    'meta_value'    => __( 'Custom Field', 'essential-addons-for-elementor-lite' )
	    );

        return $orderby;
    }

    /**
     * Get Post Categories
     *
     * @return array
     */
    public static function get_terms_list($taxonomy = 'category', $key = 'term_id')
    {
        $options = [];
        $terms = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => true,
        ]);

        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $term) {
                $options[$term->{$key}] = $term->name;
            }
        }

        return $options;
    }

    /**
     * Get all elementor page templates
     *
     * @param  null  $type
     *
     * @return array
     */
    public static function get_elementor_templates($type = null)
    {
        $options = [];

        if ($type) {
            $args = [
                'post_type' => 'elementor_library',
                'posts_per_page' => -1,
            ];
            $args['tax_query'] = [
                [
                    'taxonomy' => 'elementor_library_type',
                    'field' => 'slug',
                    'terms' => $type,
                ],
            ];

            $page_templates = get_posts($args);

            if (!empty($page_templates) && !is_wp_error($page_templates)) {
                foreach ($page_templates as $post) {
                    $options[$post->ID] = $post->post_title;
                }
            }
        } else {
            $options = self::get_query_post_list('elementor_library');
        }

        return $options;
    }

    /**
     * Get all Authors
     *
     * @return array
     */
	public static function get_authors_list() {
		$args = [
			'capability'          => [ 'edit_posts' ],
			'has_published_posts' => true,
			'fields'              => [
				'ID',
				'display_name',
			],
		];

		// Capability queries were only introduced in WP 5.9.
		if ( version_compare( $GLOBALS['wp_version'], '5.9-alpha', '<' ) ) {
			$args['who'] = 'authors';
			unset( $args['capability'] );
		}

		$users = get_users( $args );

		if ( ! empty( $users ) ) {
			return wp_list_pluck( $users, 'display_name', 'ID' );
		}

		return [];
	}

    /**
     * Get all Tags
     *
     * @param  array  $args
     *
     * @return array
     */
    public static function get_tags_list($args = array())
    {
        $options = [];
        $tags = get_tags($args);

        if (!is_wp_error($tags) && !empty($tags)) {
            foreach ($tags as $tag) {
                $options[$tag->term_id] = $tag->name;
            }
        }

        return $options;
    }

    /**
     * Get all taxonomies by post
     *
     * @param  array   $args
     *
     * @param  string  $output
     * @param  string  $operator
     *
     * @return array
     */
    public static function get_taxonomies_by_post($args = [], $output = 'names', $operator = 'and')
    {
        global $wp_taxonomies;

        $field = ('names' === $output) ? 'name' : false;

        // Handle 'object_type' separately.
        if (isset($args['object_type'])) {
            $object_type = (array) $args['object_type'];
            unset($args['object_type']);
        }

        $taxonomies = wp_filter_object_list($wp_taxonomies, $args, $operator);

        if (isset($object_type)) {
            foreach ($taxonomies as $tax => $tax_data) {
                if (!array_intersect($object_type, $tax_data->object_type)) {
                    unset($taxonomies[$tax]);
                }
            }
        }

        if ($field) {
            $taxonomies = wp_list_pluck($taxonomies, $field);
        }

        return $taxonomies;
    }

    /**
     * Get Contact Form 7 [ if exists ]
     */
    public static function get_wpcf7_list()
    {
        $options = array();

        if (function_exists('wpcf7')) {
            $wpcf7_form_list = get_posts(array(
                'post_type' => 'wpcf7_contact_form',
                'showposts' => 999,
            ));
            $options[0] = esc_html__('Select a Contact Form', 'essential-addons-for-elementor-lite');
            if (!empty($wpcf7_form_list) && !is_wp_error($wpcf7_form_list)) {
                foreach ($wpcf7_form_list as $post) {
                    $options[$post->ID] = $post->post_title;
                }
            } else {
                $options[0] = esc_html__('Create a Form First', 'essential-addons-for-elementor-lite');
            }
        }
        return $options;
    }

    /**
     * Get Gravity Form [ if exists ]
     *
     * @return array
     */
    public static function get_gravity_form_list()
    {
        $options = array();

        if (class_exists('GFCommon')) {
            $gravity_forms = \RGFormsModel::get_forms(null, 'title');

            if (!empty($gravity_forms) && !is_wp_error($gravity_forms)) {

                $options[0] = esc_html__('Select Gravity Form', 'essential-addons-for-elementor-lite');
                foreach ($gravity_forms as $form) {
                    $options[$form->id] = $form->title;
                }

            } else {
                $options[0] = esc_html__('Create a Form First', 'essential-addons-for-elementor-lite');
            }
        }

        return $options;
    }

    /**
     * Get WeForms Form List
     *
     * @return array
     */
    public static function get_weform_list()
    {
        $wpuf_form_list = get_posts(array(
            'post_type' => 'wpuf_contact_form',
            'showposts' => 999,
        ));

        $options = array();

        if (!empty($wpuf_form_list) && !is_wp_error($wpuf_form_list)) {
            $options[0] = esc_html__('Select weForm', 'essential-addons-for-elementor-lite');
            foreach ($wpuf_form_list as $post) {
                $options[$post->ID] = $post->post_title;
            }
        } else {
            $options[0] = esc_html__('Create a Form First', 'essential-addons-for-elementor-lite');
        }

        return $options;
    }

    /**
     * Get Ninja Form List
     *
     * @return array
     */
    public static function get_ninja_form_list()
    {
        $options = array();

        if (class_exists('Ninja_Forms')) {
            $contact_forms = Ninja_Forms()->form()->get_forms();

            if (!empty($contact_forms) && !is_wp_error($contact_forms)) {

                $options[0] = esc_html__('Select Ninja Form', 'essential-addons-for-elementor-lite');

                foreach ($contact_forms as $form) {
                    $options[$form->get_id()] = $form->get_setting('title');
                }
            }
        } else {
            $options[0] = esc_html__('Create a Form First', 'essential-addons-for-elementor-lite');
        }

        return $options;
    }

    /**
     * Get Caldera Form List
     *
     * @return array
     */
    public static function get_caldera_form_list()
    {
        $options = array();

        if (class_exists('Caldera_Forms')) {
            $contact_forms = \Caldera_Forms_Forms::get_forms(true, true);

            if (!empty($contact_forms) && !is_wp_error($contact_forms)) {
                $options[0] = esc_html__('Select Caldera Form', 'essential-addons-for-elementor-lite');
                foreach ($contact_forms as $form) {
                    $options[$form['ID']] = $form['name'];
                }
            }
        } else {
            $options[0] = esc_html__('Create a Form First', 'essential-addons-for-elementor-lite');
        }

        return $options;
    }

    /**
     * Get WPForms List
     *
     * @return array
     */
    public static function get_wpforms_list()
    {
        $options = array();

        if (class_exists('\WPForms\WPForms')) {
            $args = array(
                'post_type' => 'wpforms',
                'posts_per_page' => -1,
            );

            $contact_forms = get_posts($args);

            if (!empty($contact_forms) && !is_wp_error($contact_forms)) {
                $options[0] = esc_html__('Select a WPForm', 'essential-addons-for-elementor-lite');
                foreach ($contact_forms as $post) {
                    $options[$post->ID] = $post->post_title;
                }
            }
        } else {
            $options[0] = esc_html__('Create a Form First', 'essential-addons-for-elementor-lite');
        }

        return $options;
    }



    /**
     * Resolve the data provider Ninja Tables will fetch a table's rows through.
     *
     * Mirrors ninjaTablesGetTablesDataByID(), which collapses both CSV providers
     * onto the single `csv` row handler before firing the fetch filter.
     *
     * @param int $table_id
     *
     * @return string
     */
    public static function get_ninja_table_provider($table_id)
    {
        if (!function_exists('ninja_table_get_data_provider')) {
            return '';
        }

        $provider = ninja_table_get_data_provider($table_id);

        return in_array($provider, ['csv', 'google-csv'], true) ? 'csv' : $provider;
    }

    /**
     * Whether Advanced Data Table can actually render a given Ninja Table.
     *
     * Ninja Tables returns rows through a per-provider `ninja_tables_fetching_table_rows_*`
     * filter and falls back to an empty array when nothing is hooked to it. Drag & Drop
     * tables never register a handler — they persist a finished markup blob rather than
     * queryable rows — and neither do providers whose handler ships in an add-on that is
     * not active. Both cases would otherwise render as a bare "No content found".
     *
     * @param int $table_id
     *
     * @return bool
     */
    public static function is_ninja_table_supported($table_id)
    {
        $provider = self::get_ninja_table_provider($table_id);

        if (empty($provider)) {
            return false;
        }

        // Drag & Drop tables never register a row handler — the builder persists its
        // grid as post meta instead of queryable rows — but Advanced Data Table reads
        // that grid directly. An empty one is a table still being built, not an
        // unsupported one, so it reports as supported and renders "No content found".
        if ('drag_and_drop' === $provider) {
            return true;
        }

        return (bool) has_filter('ninja_tables_fetching_table_rows_' . $provider);
    }

    /**
     * The saved grid of a Ninja Tables Drag & Drop table.
     *
     * @param int $table_id
     *
     * @return array Empty when the table was never built or is not a builder table.
     */
    public static function get_ninja_builder_table_data($table_id)
    {
        $table_data = get_post_meta($table_id, '_ninja_table_builder_table_data', true);

        if (empty($table_data['data']) || !is_array($table_data['data'])) {
            return [];
        }

        return $table_data;
    }

    /**
     * The markup Ninja Tables' Drag & Drop builder saved for a table.
     *
     * Written by the builder on save, so it is empty for a table created from a
     * ready-made template and never opened — callers must have a fallback.
     *
     * @param int $table_id
     *
     * @return string
     */
    public static function get_ninja_builder_table_html($table_id)
    {
        $markup = get_post_meta($table_id, '_ninja_table_builder_table_html', true);

        if (!is_string($markup) || '' === trim($markup)) {
            return '';
        }

        // The builder resolves icon masks against the Pro plugin URL in JavaScript, so
        // on a site without Ninja Tables Pro every icon is saved pointing at the literal
        // string "null". Repoint those at whichever plugin actually ships the icon.
        $icons_base = defined('NINJAPROPLUGIN_URL') ? NINJAPROPLUGIN_URL : (defined('NINJA_TABLES_DIR_URL') ? NINJA_TABLES_DIR_URL : '');

        if ($icons_base) {
            $markup = str_replace('null/assets/libs/icons/', rtrim($icons_base, '/') . '/assets/libs/icons/', $markup);
        }

        return $markup;
    }

    /**
     * URL of a Drag & Drop builder icon, by the name the builder stored.
     *
     * The full icon set ships with Ninja Tables Pro; the free plugin carries a small
     * subset. An already absolute value (a custom image) is returned as-is.
     *
     * @param string $name
     *
     * @return string Empty when there is nowhere to load the icon from.
     */
    public static function get_ninja_builder_icon_url($name)
    {
        if (!is_string($name) || '' === $name) {
            return '';
        }

        if (preg_match('#^(https?:)?//#', $name)) {
            return $name;
        }

        $base = defined('NINJAPROPLUGIN_URL') ? NINJAPROPLUGIN_URL : (defined('NINJA_TABLES_DIR_URL') ? NINJA_TABLES_DIR_URL : '');

        if (!$base) {
            return '';
        }

        return rtrim($base, '/') . '/assets/libs/icons/' . rawurlencode($name) . '.svg';
    }

    /**
     * Tags allowed when printing Ninja Tables Drag & Drop builder markup.
     *
     * Adds what the builder's own components emit on top of the widget allowlist:
     * inline SVG for star ratings, and styled buttons.
     *
     * @return array
     */
    public static function eael_ninja_builder_allowed_tags()
    {
        return self::eael_allowed_tags([
            // DOMDocument lowercases attribute names, so accept both spellings of viewBox.
            'svg'    => [
                'xmlns'       => [],
                'viewbox'     => [],
                'viewBox'     => [],
                'width'       => [],
                'height'      => [],
                'fill'        => [],
                'style'       => [],
                'class'       => [],
                'aria-hidden' => [],
            ],
            'path'   => [
                'd'            => [],
                'fill'         => [],
                'stroke'       => [],
                'stroke-width' => [],
            ],
            'g'      => [
                'fill'      => [],
                'stroke'    => [],
                'transform' => [],
            ],
            'button' => [
                'style'         => [],
                'aria-disabled' => [],
            ],
            'span'   => [ 'role' => [] ],
            'div'    => [ 'role' => [] ],
        ]);
    }

    /**
     * Sanitise Ninja Tables Drag & Drop builder markup for output.
     *
     * The builder bakes a table's whole appearance into inline styles — `mask-image`
     * for icons, `background` and `border` written as rgb(), flex alignment — and
     * WordPress's default CSS filter drops every one of those, which is what leaves
     * the table unstyled and its icons invisible. Widen the CSS property allowlist for
     * this one call while keeping the tag and attribute allowlist, so wp_kses still
     * strips scripts and event handlers.
     *
     * @param string $html
     *
     * @return string
     */
    public static function eael_ninja_builder_kses($html)
    {
        $allowed_properties = static function ($properties) {
            return array_merge((array) $properties, [
                'mask', 'mask-image', 'mask-size', 'mask-repeat', 'mask-position',
                '-webkit-mask-image', '-webkit-mask-size', '-webkit-mask-repeat', '-webkit-mask-position',
                'display', 'flex', 'flex-direction', 'flex-wrap', 'gap', 'align-items', 'justify-content',
                'position', 'top', 'right', 'bottom', 'left', 'z-index',
                'transform', 'box-shadow', 'filter', 'opacity', 'transition',
                'overflow', 'overflow-x', 'overflow-y', 'overflow-wrap', 'word-break', 'white-space',
                'text-decoration', 'list-style-type', 'vertical-align', 'line-height',
                'border-collapse', 'border-spacing', 'table-layout', 'stroke', 'fill',
            ]);
        };

        // rgb()/hsl() colours and url() icon masks are the only CSS functions the builder
        // emits that core's check rejects. Allow those, still refusing anything else and
        // any url() that is not a plain asset reference.
        $allow_css = static function ($allowed, $css_test_string) {
            if ($allowed) {
                return $allowed;
            }

            if (preg_match_all('/url\(\s*([\'"]?)([^)\'"]*)\1\s*\)/i', $css_test_string, $urls)) {
                foreach ($urls[2] as $url) {
                    $url = trim($url);

                    if ('' === $url || wp_kses_bad_protocol($url, ['http', 'https']) !== $url) {
                        return false;
                    }
                }
            }

            $stripped = preg_replace('/\b(?:rgba?|hsla?|url)\((?:[^()]|\([^()]*\))*\)/i', '', $css_test_string);

            return null !== $stripped && 0 === preg_match('%[\\\(&=}]|/\*%', $stripped);
        };

        add_filter('safe_style_css', $allowed_properties);
        add_filter('safecss_filter_attr_allow_css', $allow_css, 10, 2);

        $html = wp_kses($html, self::eael_ninja_builder_allowed_tags(), self::eael_allowed_protocols());

        remove_filter('safecss_filter_attr_allow_css', $allow_css, 10);
        remove_filter('safe_style_css', $allowed_properties);

        return $html;
    }

    /**
     * Human readable name for a Ninja Tables data provider, for use in notices.
     *
     * @param string $provider
     *
     * @return string
     */
    public static function get_ninja_table_provider_label($provider)
    {
        $labels = [
            'drag_and_drop' => __('Drag & Drop', 'essential-addons-for-elementor-lite'),
            'csv'           => __('CSV', 'essential-addons-for-elementor-lite'),
            'fluent-form'   => __('Fluent Forms', 'essential-addons-for-elementor-lite'),
            'wp_fct'        => __('FluentCart', 'essential-addons-for-elementor-lite'),
        ];

        return isset($labels[$provider]) ? $labels[$provider] : $provider;
    }

    public static function get_ninja_tables_list()
    {
        $tables = get_posts([
            'post_type' => 'ninja-table',
            'post_status' => 'publish',
            'posts_per_page' => '-1',
        ]);

        if (empty($tables)) {
            return [];
        }

        $options = [];

        foreach ($tables as $table) {
            $title = $table->post_title;

            if (!self::is_ninja_table_supported($table->ID)) {
                $title = sprintf(
                    /* translators: 1: Ninja Table title, 2: Ninja Tables data provider name, e.g. "Drag & Drop". */
                    __('%1$s (%2$s, not supported)', 'essential-addons-for-elementor-lite'),
                    $title,
                    self::get_ninja_table_provider_label(self::get_ninja_table_provider($table->ID))
                );
            }

            $options[$table->ID] = $title;
        }

        return $options;
    }

    /**
     * Point the Post Grid "Terms From" setting at the taxonomy the selected source uses.
     *
     * A custom post type keeps its taxonomy in its own `eael_{post_type}_terms` control,
     * and products use product_cat / product_tag. The first render and Load More both
     * run this, so the cards Load More adds show the same terms as the first ones.
     *
     * @param array $settings Post Grid widget settings.
     *
     * @return array
     */
    public static function eael_post_grid_terms_settings( $settings ) {
        $post_type = isset( $settings['post_type'] ) ? $settings['post_type'] : '';

        if ( ! in_array( $post_type, [ 'post', 'page', 'product', 'by_id', 'source_dynamic' ] ) ) {
            $settings['eael_post_terms'] = empty( $settings["eael_{$post_type}_terms"] ) ? '' : $settings["eael_{$post_type}_terms"];
        } elseif ( 'product' === $post_type ) {
            $terms_from                  = isset( $settings['eael_post_terms'] ) ? $settings['eael_post_terms'] : '';
            $settings['eael_post_terms'] = 'category' === $terms_from ? 'product_cat' : ( 'tags' === $terms_from ? 'product_tag' : $terms_from );
        }

        return $settings;
    }

    public static function get_terms_as_list($term_type = 'category', $length = 1)
    {
	    $terms = get_the_terms( get_the_ID(), $term_type );

        if ($term_type === 'category') {
            $terms = get_the_category();
        }

        if ($term_type === 'tags') {
            $terms = get_the_tags();
        }

        if (empty($terms)) {
            return;
        }

        $count = 0;

        $html = '<ul class="post-carousel-categories">';
        foreach ($terms as $term) {
            if ( $count === absint( $length ) ) {
                break;
            }
            $link = ($term_type === 'category') ? get_category_link($term->term_id) : get_tag_link($term->term_id);
            $html .= '<li>';
            $html .= '<a href="' . esc_url($link) . '">';
            $html .= esc_html( $term->name );
            $html .= '</a>';
            $html .= '</li>';
            $count++;
        }
        $html .= '</ul>';

        return $html;

    }

	/**
	 * Returns product categories list
	 *
	 * @return string
	 */
	public static function get_product_categories_list($terms_name) {
		global $product;

		if ( ! is_a( $product, 'WC_Product' ) ) {
			return ''; 
		}

		$separator = '';
		$before    = '<ul class="eael-product-cats"><li>';
		$after     = '</li></ul>';

		return get_the_term_list( $product->get_id(), $terms_name, $before, $separator, $after );
	}

    /**
     * This function is responsible for counting doc post under a category.
     *
     * @param int $term_count
     * @param int $term_id
     * @return int $term_count;
     */
    public static function get_doc_post_count($term_count = 0, $term_id = 0)
    {
        $tax_terms = get_terms([
            'taxonomy' => 'doc_category',
            'child_of' => $term_id
        ]);

        foreach ($tax_terms as $tax_term) {
            $term_count += $tax_term->count;
        }

        return $term_count;
    }

    public static function get_dynamic_args(array $settings, array $args)
    {
	    if ( $settings['post_type'] === 'source_dynamic' && ( is_archive() || is_search() ) ) {
            $data = get_queried_object();

            // On a post type archive the queried object can be a page that stands in for
            // the archive: WooCommerce 11.0+ returns the Shop page for the product archive
            // and for product search. Its post type is "page", not the archive's, so the
            // post type is read from the main query there (#1045).
            if ( isset( $data->post_type ) && ! is_post_type_archive() ) {
                $args['post_type'] = $data->post_type;
                $args['tax_query'] = [];
            } else {
                global $wp_query;
                $args['post_type'] = $wp_query->query_vars['post_type'];
                if(!empty($wp_query->query_vars['s'])){
                    $args['s'] = $wp_query->query_vars['s'];
                    $args['offset'] = 0;
                }
            }

            if ( isset( $data->taxonomy ) ) {
                $args[ 'tax_query' ][] = [
                    'taxonomy' => $data->taxonomy,
                    'field'    => 'term_id',
                    'terms'    => $data->term_id,
                ];
            }

            if (get_query_var('author') > 0) {
                $args['author__in'] = get_query_var('author');
            }

            if (get_query_var('s')!='') {
                $args['s'] = get_query_var('s');
            }

            if (get_query_var('year') || get_query_var('monthnum') || get_query_var('day')) {
                $args['date_query'] = [
                    'year' => get_query_var('year'),
                    'month' => get_query_var('monthnum'),
                    'day' => get_query_var('day'),
                ];
            }

            if (!empty($args['tax_query'])) {
                $args['tax_query']['relation'] = 'AND';
            }

            $args[ 'meta_query' ] = [ 'relation' => 'AND' ];
            $show_stock_out_products = isset( $settings['eael_product_out_of_stock_show'] ) ? $settings['eael_product_out_of_stock_show'] : 'yes';

            if ( get_option( 'woocommerce_hide_out_of_stock_items' ) == 'yes' || 'yes' !== $show_stock_out_products  ) {
                $args[ 'meta_query' ][] = [
                    'key'   => '_stock_status',
                    'value' => 'instock'
                ];
            }
            if( 'product' === $args['post_type'] && function_exists('whols_lite') ){
                $args['meta_query'] = array_filter( apply_filters( 'woocommerce_product_query_meta_query', $args['meta_query'], new \WC_Query() ) );
            }
        }

        return $args;
    }

    public static function get_multiple_kb_terms($prettify = false, $term_id = true)
    {
        $args = [
            'taxonomy' => 'knowledge_base',
            'hide_empty' => true,
            'parent' => 0,
        ];

        $terms = get_terms($args);

        if (is_wp_error($terms)) {
            return [];
        }

        if ($prettify) {
            $pretty_taxonomies = [];

            foreach ($terms as $term) {
                $pretty_taxonomies[$term_id ? $term->term_id : $term->slug] = $term->name;
            }

            return $pretty_taxonomies;
        }

        return $terms;
    }

    public static function get_betterdocs_multiple_kb_status()
    {
        if (\BetterDocs_DB::get_settings('multiple_kb') == 1) {
            return 'true';
        }

        return '';
    }

    public static function get_query_post_list($post_type = 'any', $limit = -1, $search = '')
    {
        global $wpdb;
        $where = '';
        $data = [];

        if (-1 == $limit) {
            $limit = '';
        } elseif (0 == $limit) {
            $limit = "limit 0,1";
        } else {
            $limit = $wpdb->prepare(" limit 0,%d", esc_sql($limit));
        }

        if ('any' === $post_type) {
            $in_search_post_types = get_post_types(['exclude_from_search' => false]);
            if (empty($in_search_post_types)) {
                $where .= ' AND 1=0 ';
            } else {
                $where .= " AND {$wpdb->posts}.post_type IN ('" . join("', '",
                    array_map('esc_sql', $in_search_post_types)) . "')";
            }
        } elseif (!empty($post_type)) {
            $where .= $wpdb->prepare(" AND {$wpdb->posts}.post_type = %s", esc_sql($post_type));
        }

        if (!empty($search)) {
            $where .= $wpdb->prepare(" AND {$wpdb->posts}.post_title LIKE %s", '%' . esc_sql($search) . '%');
        }

        $query = "select post_title,ID  from $wpdb->posts where post_status = 'publish' $where $limit";

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $results = $wpdb->get_results($query);
        if (!empty($results)) {
            foreach ($results as $row) {
                $data[$row->ID] = $row->post_title;
            }
        }
        return $data;
    }

    /**
     * Whether a page's widget settings may be served to the current request.
     *
     * The settings can hold secrets (API tokens, keys) and private-page content, so a
     * public (nopriv) request must only reach a published, non-password page; anything
     * else requires edit access to that page. Guards the AJAX settings lookups that
     * take a client-supplied page_id (#settings-disclosure).
     *
     * @param int $page_id Post ID.
     *
     * @return bool
     */
    public static function eael_widget_settings_readable( $page_id ) {
        $page_id = (int) $page_id;
        if ( ! $page_id ) {
            return false;
        }

        // SECURITY: never serve widget settings read from a revision to a public
        // request. A revision keeps post_status='inherit' and a copy of the parent's
        // _elementor_data, so a prior-but-reverted value (e.g. an elevated
        // register_user_role, or disabled OTP/reCAPTCHA/Turnstile gates) survives in it.
        // The Login|Register form always posts the main page id (get_main_id()), never a
        // revision, so this cannot reject a legitimate submission. (#settings-disclosure)
        if ( wp_is_post_revision( $page_id ) ) {
            return current_user_can( 'edit_post', $page_id );
        }

        if ( current_user_can( 'edit_post', $page_id ) ) {
            return true;
        }

        $post = get_post( $page_id );
        if ( ! $post ) {
            return false;
        }

        $public_status = in_array( get_post_status( $post ), [ 'publish', 'inherit' ], true );

        return $public_status && ! post_password_required( $post );
    }

    public static function eael_get_widget_settings( $page_id, $widget_id ) {
        if ( ! self::eael_widget_settings_readable( $page_id ) ) {
            return [];
        }
        $document = Plugin::$instance->documents->get( $page_id );
        $settings = [];
        if ( $document ) {
            $elements    = Plugin::instance()->documents->get( $page_id )->get_elements_data();
            $widget_data = self::find_element_recursive( $elements, $widget_id );
            if (!empty($widget_data) && is_array($widget_data)) {
                $widget      = Plugin::instance()->elements_manager->create_element_instance( $widget_data );
            }
            if ( !empty($widget) ) {
                $settings    = $widget->get_settings_for_display();
            }
        }
        return $settings;
    }

    /**
     * Get Widget data.
     *
     * @param array  $elements Element array.
     * @param string $form_id  Element ID.
     *
     * @return bool|array
     */
    public static function find_element_recursive( $elements, $form_id ) {

        foreach ( $elements as $element ) {
            if ( $form_id === $element['id'] ) {
                return $element;
            }

            if ( ! empty( $element['elements'] ) ) {
                $element = self::find_element_recursive( $element['elements'], $form_id );

                if ( $element ) {
                    return $element;
                }
            }
        }

        return false;
    }

	/**
	 * eael_pagination
     * Generate post pagination
     *
	 * @param $args array wp_query param
	 * @param $settings array Elementor widget setting data
	 *
     * @access public
	 * @return string|void
     * @since 3.3.0
	 */
	public static function eael_pagination ($args, $settings) {

		$pagination_Count          = intval( $args['total_post'] ?? 0 );
		$paginationLimit           = intval( $settings['eael_product_grid_products_count'] ) ?: 4;
		$pagination_Paginationlist = ceil( $pagination_Count / $paginationLimit );
		$widget_id                 = sanitize_key( $settings['eael_widget_id'] );
		$page_id                   = intval( $settings['eael_page_id'] );
		$next_label                = $settings['pagination_next_label'];
		$adjacents                 = "2";
		$setPagination             = "";
		$template_info             = [
			'dir'       => 'free',
			'file_name'  => 'default',
			'name'      => $settings['eael_widget_name']
		];

        // Template file names are simple slugs. Only accept slug-safe values so an
        // untrusted saved setting cannot inject characters into the data-template attribute below.
        $eael_template_slug = '/^[A-Za-z0-9_-]+$/';
        if ( ! empty( $settings['eael_dynamic_template_Layout'] ) && preg_match( $eael_template_slug, $settings['eael_dynamic_template_Layout'] ) ) {
            $template_info['file_name'] = $settings['eael_dynamic_template_Layout'];
        } else if ( ! empty( $settings['eael_product_grid_template'] ) && preg_match( $eael_template_slug, $settings['eael_product_grid_template'] ) ) {
            $template_info['file_name'] = $settings['eael_product_grid_template'];
        }

		if( $pagination_Paginationlist > 0 ){

			$setPagination .="<nav id='{$widget_id}-eael-pagination' class='eael-woo-pagination' data-plimit='$paginationLimit' data-totalpage ='{$args['total_post']}' data-widgetid='{$widget_id}' data-pageid='$page_id' data-args='".http_build_query( $args )."'  data-template='".esc_attr( wp_json_encode( $template_info ) )."'>";
			    $setPagination .="<ul class='page-numbers'>";

                    if ( $pagination_Paginationlist < 7 + ($adjacents * 2) ){
                        for ( $pagination = 1; $pagination <= $pagination_Paginationlist; $pagination ++ ) {
                            $active        = ( $pagination == 0 || $pagination == 1 ) ? 'current' : '';
	                        $setPagination .= sprintf("<li><a href='javascript:void(0);' id='post' class='page-numbers %s' data-pnumber='%2\$d'>%2\$d</a></li>" , esc_attr( $active ) ,esc_html( $pagination ) );
                        }

                    } else if ( $pagination_Paginationlist >= 5 + ($adjacents * 2) ){
                        for ( $pagination = 1; $pagination <= 4 + ( $adjacents * 2 ); $pagination ++ ) {
                            $active        = ( $pagination == 0 || $pagination == 1 ) ? 'current' : '';
	                        $setPagination .= sprintf("<li><a href='javascript:void(0);' id='post' class='page-numbers %s' data-pnumber='%2\$d'>%2\$d</a></li>" ,esc_attr( $active ) ,esc_html( $pagination ) );
                        }

                        $setPagination .="<li class='pagitext dots'>...</li>";
                        $setPagination .= sprintf("<li><a href='javascript:void(0);' id='post' class='page-numbers %s' data-pnumber='%2\$d'>%2\$d</a></li>" ,esc_attr( $active ) ,esc_html( $pagination ) );
                    }

                    if ($pagination_Paginationlist > 1) {
                        $setPagination .= "<li class='pagitext'><a href='javascript:void(0);' class='page-numbers' data-pnumber='2'>".esc_html( $next_label )."</a></li>";
                    }

                $setPagination .="</ul>";
			$setPagination .="</nav>";

			return $setPagination;
		}
	}

	public static function eael_product_quick_view ($product, $settings, $widget_id) {

		$sale_badge_align  = isset( $settings['eael_product_sale_badge_alignment'] ) ? $settings['eael_product_sale_badge_alignment'] : '';
		$sale_badge_preset = isset( $settings['eael_product_sale_badge_preset'] ) ? $settings['eael_product_sale_badge_preset'] : '';
		$sale_text         = ! empty( $settings['eael_product_carousel_sale_text'] ) ? $settings['eael_product_carousel_sale_text'] : (! empty( $settings['eael_product_sale_text'] ) ? $settings['eael_product_sale_text'] :( !empty( $settings['eael_product_gallery_sale_text'] ) ? $settings['eael_product_gallery_sale_text'] : 'Sale!' ));
		$stockout_text     = ! empty( $settings['eael_product_carousel_stockout_text'] ) ? $settings['eael_product_carousel_stockout_text'] : (! empty( $settings['eael_product_stockout_text'] ) ? $settings['eael_product_stockout_text'] : ( !empty($settings['eael_product_gallery_stockout_text']) ? $settings['eael_product_gallery_stockout_text'] : 'Stock Out' ));
        $tag               = ! empty( $settings['eael_product_quick_view_title_tag'] ) ? self::eael_validate_html_tag( $settings['eael_product_quick_view_title_tag'] ) : 'h1';
        
        remove_action( 'eael_woo_single_product_summary', 'woocommerce_template_single_title', 5 );
        add_action( 'eael_woo_single_product_summary', function () use ( $tag ) {
            printf('<%1$s class="eael-product-quick-view-title product_title entry-title">%2$s</%1$s>',esc_html( $tag ), wp_kses( get_the_title(), Helper::eael_allowed_tags() ));
        }, 5 );

        // Quick View Buy Now button — rendered inside form.cart via woocommerce_after_add_to_cart_button hook
        $qv_buy_now_enabled = isset( $settings['eael_product_carousel_qv_buy_now'] ) && 'yes' === $settings['eael_product_carousel_qv_buy_now'];
        if ( $qv_buy_now_enabled && $product->is_purchasable() && $product->is_in_stock() ) {
            $qv_buy_now_text = ! empty( $settings['eael_product_carousel_qv_buy_now_text'] ) ? $settings['eael_product_carousel_qv_buy_now_text'] : '';
            $qv_buy_now_icon = ! empty( $settings['eael_product_carousel_qv_buy_now_icon'] ) ? $settings['eael_product_carousel_qv_buy_now_icon'] : [];
            $qv_checkout_url = wc_get_checkout_url();

            add_action( 'woocommerce_after_add_to_cart_button', function () use ( $qv_buy_now_text, $qv_buy_now_icon, $qv_checkout_url ) {
                ?>
                <button type="button" class="eael-popup-buy-now-button" data-checkout-url="<?php echo esc_url( $qv_checkout_url ); ?>" aria-label="<?php echo esc_attr( $qv_buy_now_text ? $qv_buy_now_text : __( 'Buy Now', 'essential-addons-for-elementor-lite' ) ); ?>">
                    <?php if ( ! empty( $qv_buy_now_icon['value'] ) ) {
                        Icons_Manager::render_icon( $qv_buy_now_icon, [ 'aria-hidden' => 'true' ] );
                    } ?>
                    <?php if ( ! empty( $qv_buy_now_text ) ) { ?>
                        <span class="eael-buy-now-text"><?php echo esc_html( $qv_buy_now_text ); ?></span>
                    <?php } ?>
                </button>
                <?php
            } );
        }

        $popup_classes = array();

        if ( isset( $settings['eael_product_quick_view_hide_categories'] ) && 'yes' === $settings['eael_product_quick_view_hide_categories'] ) {
            $popup_classes[] = 'eael-quick-view-hide-categories';
        }
        if ( isset( $settings['eael_product_quick_view_hide_quantity'] ) && 'yes' === $settings['eael_product_quick_view_hide_quantity'] ) {
            $popup_classes[] = 'eael-quick-view-hide-quantity';
        }
	    ?>

		<div id="eaproduct<?php echo esc_attr( $widget_id . $product->get_id() ); ?>" class="eael-product-popup
		eael-product-zoom-in woocommerce">
			<div class="eael-product-modal-bg"></div>
			<div class="eael-product-popup-details <?php echo esc_attr( implode( ' ', $popup_classes ) ); ?>">
				<div id="product-<?php echo esc_attr( get_the_ID() ); ?>" <?php post_class( 'product' ); ?>>
					<div class="eael-product-image-wrap">
						<?php
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						echo ( ! $product->is_in_stock() ? '<span class="eael-onsale outofstock '.esc_attr( $sale_badge_preset ).' '.esc_attr( $sale_badge_align ).'">'. Helper::eael_wp_kses( $stockout_text ) .'</span>' : ($product->is_on_sale() ? '<span class="eael-onsale '.esc_attr( $sale_badge_preset ).' '.esc_attr( $sale_badge_align ).'">' . Helper::eael_wp_kses( $sale_text ) . '</span>' : '') );
						do_action( 'eael_woo_single_product_image' );
						?>
					</div>
					<div class="eael-product-details-wrap">
						<?php do_action( 'eael_woo_single_product_summary' ); ?>
					</div>
				</div>
				<button class="eael-product-popup-close"><i class="fas fa-times"></i></button>
			</div>

		</div>
	<?php
	}

	public static function eael_avoid_redirect_to_single_page() {
		return '';
	}

	public static function eael_woo_product_grid_actions() {

		add_filter( 'woocommerce_add_to_cart_form_action', self::eael_avoid_redirect_to_single_page(), 10 );
		add_action( 'eael_woo_before_product_loop', 'woocommerce_output_all_notices', 30 );

	}

    public static function get_local_plugin_data( $basename = '' ) {
        if ( empty( $basename ) ) {
            return false;
        }

        if ( !function_exists( 'get_plugins' ) ) {
            include_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugins = get_plugins();

        if ( !isset( $plugins[ $basename ] ) ) {
            return false;
        }

        return $plugins[ $basename ];
    }

	/**
	 * eael_validate_html_tag
	 * @param $tag
	 * @return mixed|string
	 */
    public static function eael_validate_html_tag( $tag ){
	    return in_array( strtolower( (string) $tag ), self::EAEL_ALLOWED_HTML_TAGS ) ? $tag : 'div';
    }

	/**
	 * Post meta holding the last logged-in user who wrote the post's `_elementor_data`.
	 * Set by Login_Registration::eael_record_register_settings_author().
	 */
	const ELEMENTOR_DATA_AUTHOR_KEY = '_eael_elementor_data_author';

	/**
	 * Protected meta holding, per Login | Register widget, the role that was approved
	 * when it was written. Lives here rather than on the Login_Registration trait because
	 * PHP only allows constants in traits from 8.2 onward, and the plugin supports 7.0+.
	 */
	const LR_ROLE_STATE_KEY = '_eael_lr_role_state';

	/**
	 * Users who control a post's widget settings: the post author, the last wp-admin
	 * editor (`_edit_last`) and the last user who wrote `_elementor_data` on any path
	 * (REST and imports do not update `_edit_last`). Features that act on widget
	 * settings with elevated trust must require a capability of every one of them.
	 *
	 * @param int $page_id Post ID.
	 * @return int[] Empty when nobody can be identified.
	 */
	public static function eael_page_responsible_user_ids( $page_id ) {
		$page_id = (int) $page_id;
		if ( ! $page_id ) {
			return [];
		}

		return array_values( array_unique( array_filter( array_map( 'intval', [
			get_post_meta( $page_id, '_edit_last', true ),
			get_post_field( 'post_author', $page_id ),
			get_post_meta( $page_id, self::ELEMENTOR_DATA_AUTHOR_KEY, true ),
		] ) ) ) );
	}

	/**
	 * Users who control the settings of a widget type rendered on a page.
	 *
	 * The page's own responsible users, plus those of every Elementor Pro global widget
	 * template the page embeds that contains this widget type: a global widget's
	 * settings are stored in its template, not in the page (#345 follow-up).
	 *
	 * @param int    $page_id     Page the widget is rendered on.
	 * @param string $widget_type Widget type, e.g. `eael-login-register`.
	 * @return int[] Empty when some contributing post has nobody identifiable.
	 */
	public static function eael_widget_settings_responsible_user_ids( $page_id, $widget_type ) {
		$post_ids = [ (int) $page_id ];
		$document = class_exists( '\Elementor\Plugin' ) ? Plugin::$instance->documents->get( (int) $page_id ) : null;

		if ( $document ) {
			self::eael_collect_global_template_ids( $document->get_elements_data(), (string) $widget_type, $post_ids );
		}

		$user_ids = [];
		foreach ( $post_ids as $post_id ) {
			$ids = self::eael_page_responsible_user_ids( $post_id );
			if ( empty( $ids ) ) {
				return [];
			}
			$user_ids = array_merge( $user_ids, $ids );
		}

		return array_values( array_unique( $user_ids ) );
	}

	/**
	 * Collect IDs of global widget templates in an element tree that contain a widget type.
	 *
	 * @param array  $elements    Element tree.
	 * @param string $widget_type Widget type to look for in each template.
	 * @param int[]  $post_ids    Collected IDs (by reference).
	 */
	private static function eael_collect_global_template_ids( $elements, $widget_type, &$post_ids ) {
		foreach ( (array) $elements as $element ) {
			if ( isset( $element['widgetType'] ) && 'global' === $element['widgetType'] && ! empty( $element['templateID'] ) ) {
				$template_id = (int) $element['templateID'];
				if ( ! in_array( $template_id, $post_ids, true ) && false !== strpos( (string) get_post_meta( $template_id, '_elementor_data', true ), $widget_type ) ) {
					$post_ids[] = $template_id;
				}
			}

			if ( ! empty( $element['elements'] ) ) {
				self::eael_collect_global_template_ids( $element['elements'], $widget_type, $post_ids );
			}
		}
	}

	/**
	 * Query-string key that carries the signature of load-more query args.
	 */
	const LOAD_MORE_ARGS_SIGNATURE_KEY = 'eael_args_sig';

	/**
	 * Serialise WP_Query args for a load-more button's `data-args`, signed so the
	 * `load_more` AJAX handler can tell server-built args from client-edited ones.
	 *
	 * @param array $args WP_Query args built from the widget's settings.
	 * @return string
	 */
	public static function eael_signed_load_more_args( $args ) {
		$query = http_build_query( (array) $args );

		return $query . '&' . self::LOAD_MORE_ARGS_SIGNATURE_KEY . '=' . self::eael_load_more_args_signature( $query );
	}

	/**
	 * Is the signature inside these parsed load-more args valid?
	 *
	 * @param array $args Args parsed from the request, signature key included.
	 * @return bool
	 */
	public static function eael_verify_load_more_args( $args ) {
		if ( ! is_array( $args ) || empty( $args[ self::LOAD_MORE_ARGS_SIGNATURE_KEY ] ) || ! is_string( $args[ self::LOAD_MORE_ARGS_SIGNATURE_KEY ] ) ) {
			return false;
		}

		$signature = $args[ self::LOAD_MORE_ARGS_SIGNATURE_KEY ];
		unset( $args[ self::LOAD_MORE_ARGS_SIGNATURE_KEY ] );

		return hash_equals( self::eael_load_more_args_signature( http_build_query( $args ) ), $signature );
	}

	/**
	 * @param string $query Serialised query args.
	 * @return string
	 */
	private static function eael_load_more_args_signature( $query ) {
		return hash_hmac( 'sha256', 'eael_load_more|' . $query, wp_salt( 'nonce' ) );
	}

	/**
     *
     * Strip tag based on allowed html tag
	 * eael_wp_kses
	 * @param $text
	 * @return string
	 */
	public static function eael_wp_kses( $text ) {
        if ( empty( $text ) ) {
            return '';
        }
		return wp_kses( $text, self::eael_allowed_tags(), array_merge( wp_allowed_protocols(), [ 'data' ] ) );
	}

    /**
     * List of allowed protocols for wp_kses
     *
	 * eael_allowed_protocols
	 * @return array
	 */
    public static function eael_allowed_protocols( $extra = [] ) {
        $protocols = array_merge( wp_allowed_protocols(), [ 'data' ] );
        if ( count( $extra ) > 0 ) {
			$protocols = array_merge( $protocols, $extra );
		}
        return $protocols;
	}

	/**
	 * Encode square brackets in a form plugin's rendered markup.
	 *
	 * Form widgets print the form plugin's HTML inside Elementor content, and that content
	 * is filtered through do_shortcode() again later (core's the_content at priority 11, and
	 * Elementor on templates). Text the form plugin fills into its fields keeps its square
	 * brackets, so it must not be read as a shortcode there. Browsers decode the entities in
	 * attribute values and <textarea> text, so fields still show and submit the same value.
	 *
	 * Hex entities on purpose: do_shortcode() turns &#91; and &#93; back into brackets
	 * (unescape_invalid_shortcodes), so decimal ones already in the markup are rewritten too.
	 *
	 * <script> and <style> bodies are not HTML: entities are not decoded there, and their
	 * own brackets (JS arrays, JSON, CSS attribute selectors) must stay. Only a "[" that
	 * opens a registered shortcode tag is escaped there, in that language's own syntax.
	 * See eael_encode_embedded_shortcode_brackets().
	 *
	 * @param string $html Form markup as the form plugin rendered it.
	 *
	 * @return string
	 */
	public static function eael_encode_form_shortcode_brackets( $html ) {
		if ( ! is_string( $html ) || ( false === strpbrk( $html, '[]' ) && false === strpos( $html, '&#9' ) ) ) {
			return $html;
		}

		$html_search  = [ '[', ']', '&#91;', '&#93;' ];
		$html_replace = [ '&#x5B;', '&#x5D;', '&#x5B;', '&#x5D;' ];

		$parts = preg_split(
			'#(<script\b[^>]*>.*?</script\s*>|<style\b[^>]*>.*?</style\s*>)#is',
			$html,
			-1,
			PREG_SPLIT_DELIM_CAPTURE
		);

		// The regex can only fail on a PCRE limit. Encode everything rather than leave field
		// text as it is: a broken inline script is visible, a shortcode run is not.
		if ( false === $parts ) {
			return str_replace( $html_search, $html_replace, $html );
		}

		// Odd keys are the captured <script> / <style> blocks.
		foreach ( $parts as $index => $part ) {
			$parts[ $index ] = 0 === $index % 2
				? str_replace( $html_search, $html_replace, $part )
				: self::eael_encode_embedded_shortcode_brackets( $part, $html_search, $html_replace );
		}

		return implode( '', $parts );
	}

	/**
	 * Escape the "[" of registered shortcode tags inside one <script> or <style> block.
	 *
	 * do_shortcode() does not skip these blocks, but every other "[" in them is code: only a
	 * "[" followed by a registered tag (or "[[tag", as do_shortcode() reads it) is changed.
	 *
	 * - JavaScript and JSON scripts: \u005B, which a string literal reads as "[".
	 * - Other script types (HTML templates such as text/template): &#x5B;, as in markup.
	 * - <style>: \5B followed by the space that ends a CSS escape.
	 *
	 * Attribute values in the opening tag are HTML, so they are encoded as markup.
	 *
	 * @param string   $block        A whole <script …>…</script> or <style …>…</style> block.
	 * @param string[] $html_search  Markup search list from the caller.
	 * @param string[] $html_replace Markup replacement list from the caller.
	 *
	 * @return string
	 */
	private static function eael_encode_embedded_shortcode_brackets( $block, $html_search, $html_replace ) {
		global $shortcode_tags;

		// Only on a PCRE limit: encode everything, as the caller does.
		if ( ! preg_match( '#^(<(script|style)\b[^>]*>)(.*)(</\2\s*>)$#is', $block, $match ) ) {
			return str_replace( $html_search, $html_replace, $block );
		}

		list( , $open_tag, $element, $body, $close_tag ) = $match;

		if ( 'style' === strtolower( $element ) ) {
			$replacement = '\\5B ';
		} else {
			$type = '';
			if ( preg_match( '#\stype\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))#i', $open_tag, $type_match ) ) {
				$type = strtolower( trim( implode( '', array_slice( $type_match, 1 ) ) ) );
			}

			$is_script = in_array( $type, [ '', 'module', 'importmap', 'speculationrules', 'text/babel' ], true )
				|| preg_match( '#^(?:text|application)/(?:x-)?(?:javascript|ecmascript|json|ld\+json)$#', $type );

			$replacement = $is_script ? '\\u005B' : '&#x5B;';
		}

		$open_tag = str_replace( $html_search, $html_replace, $open_tag );

		if ( false === strpos( $body, '[' ) || empty( $shortcode_tags ) || ! is_array( $shortcode_tags ) ) {
			return $open_tag . $body . $close_tag;
		}

		// Registered tags that can start at a "[" in this body, found as do_shortcode() finds
		// tag names. Keeps the pattern below short on sites with many shortcodes.
		$found = preg_match_all( '@\[([^<>&/\[\]\x00-\x20=]++)@', $body, $names );
		if ( false === $found ) {
			return $open_tag . str_replace( '[', $replacement, $body ) . $close_tag;
		}

		$tags = [];
		foreach ( array_unique( $names[1] ) as $name ) {
			$length = strlen( $name );
			for ( $end = 1; $end <= $length; $end++ ) {
				// A tag ends where do_shortcode() stops reading it: at a character other than [\w-].
				if ( $end < $length && preg_match( '/[\w-]/', $name[ $end ] ) ) {
					continue;
				}
				$tag = substr( $name, 0, $end );
				if ( isset( $shortcode_tags[ $tag ] ) ) {
					$tags[ $tag ] = preg_quote( $tag, '/' );
				}
			}
		}

		if ( empty( $tags ) ) {
			return $open_tag . $body . $close_tag;
		}

		$encoded = preg_replace_callback(
			'/\[(?=\[?(?:' . implode( '|', $tags ) . ')(?![\w-]))/',
			function () use ( $replacement ) {
				return $replacement;
			},
			$body
		);

		// PCRE limit: escape the "[" before each of those tags without the boundary check.
		if ( null === $encoded ) {
			$encoded = $body;
			foreach ( array_keys( $tags ) as $tag ) {
				$encoded = str_replace( '[' . $tag, $replacement . $tag, $encoded );
			}
		}

		return $open_tag . $encoded . $close_tag;
	}

	/**
     * List of allowed html tag for wp_kses
     *
	 * eael_allowed_tags
	 * @return array
	 */
	public static function eael_allowed_tags( $extra = [] ) {
		$allowed_tags = [
			'a'       => [
				'href'   => [],
				'title'  => [],
				'class'  => [],
				'rel'    => [],
				'id'     => [],
				'style'  => [],
				'target' => [],
				'data-elementor-open-lightbox' => [],
			],
			'q'       => [
				'cite'  => [],
				'class' => [],
				'id'    => [],
			],
			'img'     => [
                'src'            => [],
                'alt'            => [],
                'title'          => [],
                'height'         => [],
                'width'          => [],
                'class'          => [],
                'id'             => [],
                'data-lazy-src'  => [],
                'data-src'       => [],
                'data-srcset'    => [],
                'loading'        => [],
                'srcset'         => [],
                'sizes'          => [],
                'decoding'       => [],
                'fetchpriority'  => [],
            ],
			'span'    => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'dfn'     => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'time'    => [
				'datetime' => [],
				'class'    => [],
				'id'       => [],
				'style'    => [],
			],
			'cite'    => [
				'title' => [],
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'hr'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'b'       => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'p'       => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'i'       => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'u'       => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			's'       => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'br'      => [],
			'em'      => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'code'    => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'mark'    => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'small'   => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'abbr'    => [
				'title' => [],
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'strong'  => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'del'     => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'ins'     => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'sub'     => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'sup'     => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'div'     => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
			'strike'  => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'acronym' => [],
			'h1'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'h2'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'h3'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'h4'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'h5'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'h6'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'center'  => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'ul'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'ol'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'li'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'table'   => [
				'class' => [],
				'id'    => [],
				'style' => [],
				'dir'   => [],
				'align' => [],
			],
			'thead'   => [
				'class' => [],
				'id'    => [],
				'style' => [],
				'align' => [],
			],
			'tbody'   => [
				'class' => [],
				'id'    => [],
				'style' => [],
				'align' => [],
			],
			'tfoot'   => [
				'class' => [],
				'id'    => [],
				'style' => [],
				'align' => [],
			],
			'th'      => [
				'class'   => [],
				'id'      => [],
				'style'   => [],
				'align'   => [],
				'colspan' => [],
				'rowspan' => [],
			],
			'tr'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
				'align' => [],
			],
			'td'     => [
				'class'   => [],
				'id'      => [],
				'style'   => [],
				'align'   => [],
				'colspan' => [],
				'rowspan' => [],
			],
			'header' => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
            'iframe' => [
				'class'  => [],
				'id'     => [],
				'style'  => [],
				'title'  => [],
				'width'  => [],
				'height' => [],
				'src'    => [],
                'allowfullscreen' => []
			],
            'pre' => [
                'class' => [],
                'id'    => [],
                'style' => [],
            ],
            'blockquote' => [
                'cite'  => true, // URL of the source (HTML spec)
                'class' => true,
                'id'    => true,
                'style' => true, // only if you intentionally allow inline styles
            ],
            'form' => [
                'action' => true,
                'method' => true,
                'id'     => true,
                'class'  => true,
                'name'   => true,
                'novalidate' => true,
            ],
            'input' => [
                'type'        => true,
                'name'        => true,
                'value'       => true,
                'placeholder' => true,
                'id'          => true,
                'class'       => true,
                'checked'     => true,
                'disabled'    => true,
                'required'    => true,
                'readonly'    => true,
                'min'         => true,
                'max'         => true,
                'step'        => true,
                'maxlength'   => true,
                'pattern'     => true,
                'autocomplete'=> true,
            ],
            'textarea' => [
                'name'        => true,
                'rows'        => true,
                'cols'        => true,
                'placeholder' => true,
                'id'          => true,
                'class'       => true,
                'required'    => true,
                'readonly'    => true,
            ],
            'select' => [
                'name'     => true,
                'id'       => true,
                'class'    => true,
                'required' => true,
                'multiple' => true,
            ],
            'option' => [
                'value'    => true,
                'selected' => true,
                'disabled' => true,
            ],
            'label' => [
                'for'   => true,
                'class'=> true,
            ],
            'button' => [
                'type'     => true,
                'id'       => true,
                'class'    => true,
                'disabled' => true,
            ],
            // Semantic Layout Tags
            'main' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'section' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'article' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'aside' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'nav' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'footer' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'hgroup' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            // Rich Media Tags
            'video' => [
                'src'      => true,
                'poster'   => true,
                'controls' => true,
                'autoplay' => true,
                'loop'     => true,
                'muted'    => true,
                'preload'  => true,
                'width'    => true,
                'height'   => true,
                'class'    => true,
                'id'       => true,
                'style'    => true,
            ],
            'audio' => [
                'src'      => true,
                'controls' => true,
                'autoplay' => true,
                'loop'     => true,
                'muted'    => true,
                'preload'  => true,
                'class'    => true,
                'id'       => true,
                'style'    => true,
            ],
            'source' => [
                'src'   => true,
                'type'  => true,
                'media' => true,
            ],
            'track' => [
                'src'     => true,
                'kind'    => true,
                'srclang' => true,
                'label'   => true,
                'default' => true,
            ],
            // Advanced Lists
            'dl' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'dt' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'dd' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            // Figures
            'figure' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'figcaption' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            // Advanced Table Tags
            'caption' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'colgroup' => [
                'span'  => true,
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'col' => [
                'span'  => true,
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            // Interactive Elements
            'details' => [
                'open'  => true,
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'summary' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'dialog' => [
                'open'  => true,
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            // Extended Form Tags
            'fieldset' => [
                'disabled' => true,
                'form'     => true,
                'name'     => true,
                'class'    => true,
                'id'       => true,
                'style'    => true,
            ],
            'legend' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'optgroup' => [
                'label'    => true,
                'disabled' => true,
            ],
            'datalist' => [
                'id'    => true,
                'class' => true,
            ],
            'output' => [
                'for'   => true,
                'form'  => true,
                'name'  => true,
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'progress' => [
                'value' => true,
                'max'   => true,
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'meter' => [
                'value'   => true,
                'min'     => true,
                'max'     => true,
                'low'     => true,
                'high'    => true,
                'optimum' => true,
                'class'   => true,
                'id'      => true,
                'style'   => true,
            ],
            // Text Semantics
            'kbd' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'samp' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'var' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            // International Typography
            'ruby' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'rt' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
            'rp' => [
                'class' => true,
                'id'    => true,
                'style' => true,
            ],
		];

		if ( count( $extra ) > 0 ) {
			$allowed_tags = array_merge_recursive( $allowed_tags, $extra );
		}

		return apply_filters( 'eael_allowed_tags', $allowed_tags );
	}

    /**
     * List of allowed icon/svg tags for wp_kses
     *
	 * eael_allowed_icon_tags
	 * @return array
	 */
    public static function eael_allowed_icon_tags(){
        return [
            'svg'   => [
                'class'           => [],
                'aria-hidden'     => [],
                'aria-labelledby' => [],
                'role'            => [],
                'xmlns'           => [],
                'width'           => [],
                'height'          => [],
                'viewbox'         => []
            ],
            'g'     => [ 'fill'  => [] ],
            'title' => [ 'title' => [] ],
            'path'     => [
                'd'    => [], 
                'fill' => [],
                'transform' => [] 
            ],
			'i'      => [
				'class' => [],
				'id'    => [],
				'style' => []
			],
            'img'     => [
				'src'    => [],
				'alt'    => [],
				'height' => [],
				'width'  => [],
				'class'  => [],
				'id'     => [],
				'style'  => []
			],
        ];
    }

    /**
     * Allowlist for wp_kses() when rendering a user-supplied raw SVG
     * (e.g. SVG Draw's custom SVG textarea). Covers the shape/structure
     * elements SVG Draw needs while excluding <script>, <foreignObject>,
     * <use> (can reference external content) and any on* event handler
     * attribute.
     */
    public static function eael_allowed_svg_draw_tags() {
        $common_attrs = [
            'id'              => [],
            'class'           => [],
            'style'           => [],
            'fill'            => [],
            'fill-rule'       => [],
            'fill-opacity'    => [],
            'stroke'          => [],
            'stroke-width'    => [],
            'stroke-linecap'  => [],
            'stroke-linejoin' => [],
            'stroke-dasharray' => [],
            'stroke-dashoffset' => [],
            'stroke-opacity' => [],
            'opacity'         => [],
            'transform'       => [],
            'clip-rule'       => [],
            'clip-path'       => [],
        ];

        return [
            'svg'            => array_merge( $common_attrs, [
                'xmlns'   => [],
                'width'   => [],
                'height'  => [],
                'viewbox' => [],
                'role'    => [],
                'aria-hidden' => [],
                'aria-labelledby' => [],
                'preserveaspectratio' => [],
            ] ),
            'g'              => $common_attrs,
            'defs'           => $common_attrs,
            'title'          => [ 'class' => [] ],
            'desc'           => [ 'class' => [] ],
            'path'           => array_merge( $common_attrs, [ 'd' => [] ] ),
            'circle'         => array_merge( $common_attrs, [ 'cx' => [], 'cy' => [], 'r' => [] ] ),
            'ellipse'        => array_merge( $common_attrs, [ 'cx' => [], 'cy' => [], 'rx' => [], 'ry' => [] ] ),
            'rect'           => array_merge( $common_attrs, [ 'x' => [], 'y' => [], 'width' => [], 'height' => [], 'rx' => [], 'ry' => [] ] ),
            'line'           => array_merge( $common_attrs, [ 'x1' => [], 'y1' => [], 'x2' => [], 'y2' => [] ] ),
            'polyline'       => array_merge( $common_attrs, [ 'points' => [] ] ),
            'polygon'        => array_merge( $common_attrs, [ 'points' => [] ] ),
            'lineargradient' => array_merge( $common_attrs, [ 'x1' => [], 'y1' => [], 'x2' => [], 'y2' => [], 'gradientunits' => [], 'gradienttransform' => [] ] ),
            'radialgradient' => array_merge( $common_attrs, [ 'cx' => [], 'cy' => [], 'r' => [], 'fx' => [], 'fy' => [], 'gradientunits' => [], 'gradienttransform' => [] ] ),
            'stop'           => array_merge( $common_attrs, [ 'offset' => [], 'stop-color' => [], 'stop-opacity' => [] ] ),
            'clippath'       => $common_attrs,
        ];
    }

    public static function eael_fetch_color_or_global_color($settings, $control_name=''){
        if( !isset($settings[$control_name])) {
            return '';
        }

        $color = $settings[$control_name];

        if(!empty($settings['__globals__']) && !empty($settings['__globals__'][$control_name])){
            $color = $settings['__globals__'][$control_name];
            $color_arr = explode('?id=', $color); //E.x. 'globals/colors/?id=primary'

            $color_name = count($color_arr) > 1 ? $color_arr[1] : '';
            if( !empty($color_name) ) {
                $color = "var( --e-global-color-$color_name )";
            }
        }

        return $color;
    }

    /**
     * Strip characters that could break out of an inline <style> block or
     * inject new CSS rules/declarations from a user-supplied CSS value
     * (e.g. a color/size setting interpolated raw into a <style> tag).
     */
    public static function eael_sanitize_css_value( $value ) {
        return str_replace( [ '<', '>', '{', '}', ';' ], '', (string) $value );
    }

	/**
	 * Get Render Icon
	 *
	 * Used to get render Icon for \Elementor\Controls_Manager::ICONS
	 * @param array $icon             Icon Type, Icon value
	 * @param array $attributes       Icon HTML Attributes
	 * @param string $tag             Icon HTML tag, defaults to <i>
	 *
	 * @return mixed|string
	 */
	public static function get_render_icon( $icon, $attributes = [], $tag = 'i' ) {
		if ( empty( $icon['library'] ) ) {
			return false;
		}

		$output = '';

		/**
		 * When the library value is svg it means that it's a SVG media attachment uploaded by the user.
		 * Otherwise, it's the name of the font family that the icon belongs to.
		 */
		if ( 'svg' === $icon['library'] ) {
			$output = method_exists( 'Elementor\Icons_Manager', 'render_uploaded_svg_icon' ) ? Icons_Manager::render_uploaded_svg_icon( $icon['value'] ) : '';
		} else {
			$output = method_exists( 'Elementor\Icons_Manager', 'render_font_icon' ) ? Icons_Manager::render_font_icon( $icon, $attributes, $tag ) : '';
		}

		return $output;
	}

    /**
     * Get SVG html by Icon
     *
     * Used to get svg attributes from Icon class for SVG Drawing widget
     * @param string $icon             Icon
     *
     * @return string
     */
    public static function get_svg_by_icon( $icon, $attributes = [] ) {
        if ( empty( $icon ) || empty( $icon['value'] ) || empty( $icon['library'] ) ) return '';

        $svg_html = "";

        $icon_name  = str_replace( [ 'fas fa-', 'fab fa-', 'far fa-' ], '', $icon['value'] );
        $library    = str_replace( 'fa-', '', $icon['library'] );
        // The library name is interpolated into a filesystem path, so strip anything
        // that is not a plain icon-set token. This blocks "../" traversal from a
        // settings-derived value (the path read is otherwise an existence/read oracle).
        $library    = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $library );
        if ( '' === $library ) {
            return $svg_html;
        }
        $svg_object = file_get_contents( EAEL_PLUGIN_PATH . "assets/front-end/js/lib-view/icons/{$library}.json" );
        $svg_object = json_decode( $svg_object, true );
        $i_class    = str_replace(' ', '-', $icon['value']);

        if ( empty( $svg_object['icons'][$icon_name] ) ) return $svg_html;

        $icon       = $svg_object['icons'][$icon_name];
        $view_box   = "0 0 {$icon[0]} {$icon[1]}";
        $svg_html  .= "<svg ";

        $color = '';
        if( ! empty( $attributes ) ) {
            $color = $attributes['fill'] ?? '';
            unset( $attributes['fill'] );
            foreach ( $attributes as $key => $value ) {
                $svg_html .= $value ? "{$key}='{$value}' " : '';
            }
        }
        $svg_html  .= " class='svg-inline--". $i_class ."  eael-svg-icon' aria-hidden='true' data-icon='store' role='img' xmlns='http://www.w3.org/2000/svg' viewBox='{$view_box}' >";
        $svg_html  .= "<path fill='{$color}' d='{$icon[4]}'></path>";
        $svg_html  .= "</svg>";

        return $svg_html;
    }
    
    /**
     * Get product image src and Product gallery's first image src
     * 
     * @since 5.1.9
     * @return array 
     */
    public static function eael_get_woo_product_gallery_image_srcs( $product, $image_size ){
        $image_id = $product->get_image_id();
        $image_gallery_ids = $product->get_gallery_image_ids();

        $src = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src() : '';

        if ( $image_id ) {
            $src = wp_get_attachment_image_src( $image_id, $image_size );
            $src = is_array($src) ? $src[0] : $src;
        }

        $src_hover = count( $image_gallery_ids ) ? wp_get_attachment_image_src( $image_gallery_ids[0], $image_size ) : '';
        $src_hover = is_array($src_hover) ? $src_hover[0] : $src_hover;
        
        return [
            'src' => $src,
            'src_hover' => $src_hover,
        ];
    }

	/**
	 * Sanitize a 'relation' operator.
	 *
	 * @param string $relation Raw relation key from the query argument.
	 *
	 * @return string Sanitized relation ('AND' or 'OR').
	 * @since 5.3.2
	 *
	 */
	public static function eael_sanitize_relation( $relation ) {
		if ( is_string( $relation ) && 'OR' === strtoupper( $relation ) ) {
			return 'OR';
		} else {
			return 'AND';
		}
	}

	/**
	 * Normalise a date query array: the 'relation' key at every level becomes 'AND' or 'OR'.
	 *
	 * All other keys are left for WP_Date_Query to validate.
	 *
	 * @param array $date_query Date query args.
	 *
	 * @return array
	 */
	public static function eael_sanitize_date_query( $date_query ) {
		foreach ( $date_query as $key => $value ) {
			if ( 'relation' === $key ) {
				$date_query[ $key ] = self::eael_sanitize_relation( $value );
			} elseif ( is_array( $value ) ) {
				$date_query[ $key ] = self::eael_sanitize_date_query( $value );
			}
		}

		return $date_query;
	}

    /**
     * Get all ordered products by the user
     * @return boolean|array order ids
     * @since 5.8.9
     */
    public static function eael_get_all_user_ordered_products() {
        $user_id = get_current_user_id();

        if( ! $user_id ) {
            return false;
        }

        $args = array(
            'customer_id' => $user_id,
            'limit' => -1,
        );

        $orders = wc_get_orders($args);
        $product_ids = [];

        foreach( $orders as $order ){
            $items = $order->get_items();
            
            foreach($items as $item){
                $product_ids[] = $item->get_product_id();
            }
        }

        return $product_ids;
    }

	/**
	 * Get current device by screen size
	 *
	 *
	 * @return string device name.
	 * @since 5.9.1
	 *
	 */
	public static function eael_get_current_device_by_screen() {
		if ( ! session_id() ) {
			session_start( [
				'read_and_close' => true,
			] );
		}

		if ( isset( $_SESSION['eael_screen'] ) && ! empty( $breakpoints = Plugin::$instance->breakpoints->get_breakpoints_config() ) ) {
			$breakpoints = array_filter( $breakpoints, function ( $breakpoint ) {
				return $breakpoint['is_enabled'];
			} );

			if ( isset( $breakpoints['widescreen'] ) ) {
				$widescreen = $breakpoints['widescreen'];
				unset( $breakpoints['widescreen'] );
				$breakpoints['desktop'] = $widescreen;
			}else{
                $breakpoints['desktop'] = [
                    'value' => 2400
                ];
            }
            
			$current_screen = intval( $_SESSION['eael_screen'] );
			foreach ( $breakpoints as $device => $screen ) {
				if ( $current_screen <= $screen['value'] ) {
					return $device;
				}
			}

			return "widescreen";
		}

		// If no match is found, you can return a default value or handle it as needed.
		return "unknown";
	}

    public static function get_all_acf_fields() {

        if ( ! class_exists( 'ACF' ) || ! function_exists( 'acf_get_field_groups' ) ) {
            return [];
        }

        $acf_field_groups = acf_get_field_groups();

        if ( empty( $acf_field_groups ) ) return [];

        $acf_fields = [];
		foreach( $acf_field_groups as $group ){
			$default_acf_fields = acf_get_fields( $group['key'] );
			if ( ! empty( $default_acf_fields ) ) {
				foreach( $default_acf_fields as $field ) {
					$acf_fields[ $field['name'] ] = [
						'ID'    => $field['ID'],
						'key'   => $field['key'],
						'label' => $field['label'] ?? '',
						'name'  => $field['name'] ?? '',
						'type'  => $field['type'],
						'group' => $group['title'] ?? '',
					];
				}
			}
		}
    
        return $acf_fields;
    }

    public static function eael_get_attachment_id_from_url( $attachment_url ) {
        global $wpdb;
    
        // Strip the image size from the file name (if any)
        $attachment_url = preg_replace( '/-\d+x\d+(?=\.[^.\s]{2,4}$)/i', '', $attachment_url );
    
        // Prepare the query to search in the 'guid' column in 'wp_posts'
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $attachment_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT ID FROM $wpdb->posts WHERE guid = %s AND post_type = 'attachment'", $attachment_url
        ));
    
        return $attachment_id;
    }
      
    public static function eael_rating_markup( $rating, $count ) {
        $html = '';
		if ( 0 == $rating ) {
			$html  = '<div class="eael-star-rating star-rating">';
			$html .= wc_get_star_rating_html( $rating, $count );
			$html .= '</div>';
		}
		return $html;
	}

	/**
	 * Parent product of a variation.
	 *
	 * @param int $variation_id Variation ID.
	 *
	 * @return int Parent product ID, 0 when the ID is not a variation or its parent is not a product.
	 * @since 6.8.15
	 */
	public static function eael_get_variation_parent_id( $variation_id ) {
		if ( 'product_variation' !== get_post_type( $variation_id ) ) {
			return 0;
		}

		$parent_id = (int) wp_get_post_parent_id( $variation_id );
		if ( ! $parent_id || 'product' !== get_post_type( $parent_id ) ) {
			return 0;
		}

		return $parent_id;
	}

	/**
	 * Whether the current user may see a product's details.
	 *
	 * The product has to be visible in the catalog, published and not behind a password the
	 * user has not entered. A variation takes its status and password from its parent
	 * product, so the parent is checked the same way, and a variation without a parent
	 * product is never shown. Users who can edit a post skip its status and password checks.
	 *
	 * @param \WC_Product|false|null $product Product.
	 *
	 * @return bool
	 * @since 6.8.15
	 */
	public static function eael_product_readable( $product ) {
		if ( ! $product instanceof \WC_Product || ! $product->is_visible() ) {
			return false;
		}

		$post_ids = array( $product->get_id() );
		if ( $product->is_type( 'variation' ) ) {
			$parent_id = self::eael_get_variation_parent_id( $product->get_id() );
			if ( ! $parent_id ) {
				return false;
			}
			$post_ids[] = $parent_id;
		}

		foreach ( $post_ids as $post_id ) {
			if ( current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}

			$post = get_post( $post_id );
			if ( ! $post || 'publish' !== $post->post_status || post_password_required( $post ) ) {
				return false;
			}
		}

		return true;
	}

    //WooCommerce Helper Function
    public static function get_product_variation( $product_id = false ) {
		return wc_get_product( get_the_ID() );
	}
    
    public static function get_product( $product_id = false ) {
		if ( 'product_variation' === get_post_type() ) {
			return self::get_product_variation( $product_id );
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			$product = wc_get_product();
		}
		return $product;
	}

	public static function eael_onpage_edit_template_markup( $page_id, $template_id, $return = false ) {
		if ( $return ) {
			ob_start();
		}

		if ( Plugin::$instance->editor->is_edit_mode() ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$active_doc = !empty( $_GET['active-document'] ) ? sanitize_text_field( wp_unslash( $_GET['active-document'] ) ) : 0;
			$mode       = $active_doc === $template_id ? 'save' : 'edit';
			?>
			<div class='eael-onpage-edit-template-wrapper'>
				<div class='eael-onpage-edit-template' data-eael-template-id='<?php echo esc_attr( $template_id ); ?>'
					 data-page-id='<?php echo esc_attr( $page_id ); ?>' data-mode='<?php echo esc_attr( $mode ); ?>'>
					<i class='eicon-edit'></i>
					<span><?php esc_html_e( 'Edit Template', 'essential-addons-for-elementor-lite' ); ?></span>
				</div>
			</div>
			<?php
			if ( $mode === 'save' ) {
				?>
				<script>
                    (function ($) {
                        let $this = $("[data-eael-template-id='<?php echo esc_js( $template_id ); ?>']");
                        $this.find('span').text('Save & Back');
                        $this.find('i').addClass('eicon-arrow-left').removeClass('eicon-edit');
                        $this.closest('.eael-onpage-edit-template-wrapper').addClass('eael-onpage-edit-activate').parent().addClass('eael-widget-otea-active');
                    })(jQuery);
				</script>
				<?php
			}
		}

		if ( $return ) {
			return ob_get_clean();
		}
	}

    public static function eael_e_optimized_markup(){
        return Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
    }

    //Get revision id by post id
    public static function current_revision_id( $post_id = null ) {
		$current_revision_id = $post_id ?? get_the_ID();

		// Utils::get_post_autosave() dereferences get_post() without a null check and
		// builds its WHERE clause by hand, so a missing id turns into an unbounded
		// `SELECT * FROM wp_posts` (every row buffered by wpdb) plus a PHP 8 warning.
		// Bail out before that when there is no real post to look up.
		if ( empty( $current_revision_id ) || ! get_post( $current_revision_id ) ) {
			return $current_revision_id;
		}

		$autosave = Utils::get_post_autosave( $current_revision_id );

		if ( is_object( $autosave ) ) {
			$current_revision_id = $autosave->ID;
		}

		return $current_revision_id;
	}

	public static function is_elementor_publish_template( $template_id ) {
		$template_id = absint( $template_id );

		return get_post_status( $template_id ) === 'publish' && get_post_type( $template_id ) === 'elementor_library';
	}

	/**
	 * Clamp a product-query post_status list to what the current viewer may see.
	 *
	 * Non-public statuses (draft/pending/future/private) are only honoured for
	 * users who can edit others' products (shop managers / admins). Everyone else
	 * — including logged-out visitors — is forced to 'publish'. This prevents the
	 * WooCommerce listing widgets (Product Grid / Woo Product List / Carousel)
	 * from leaking pending/scheduled/draft products through a saved or default
	 * post_status control value on an anonymous render.
	 *
	 * @param mixed  $statuses Requested status(es) — array or single string.
	 * @param string $context  Reserved for future per-widget filtering.
	 *
	 * @return array Sanitized, capability-clamped status list (never empty).
	 */
	/**
	 * Render a saved Elementor template only when it is a *published* elementor_library
	 * post. Every widget/extension that echoes a settings-selected template id must go
	 * through here so a draft/private/pending template — or an id injected via Elementor
	 * copy-paste / JSON import by a low-privilege editor — can never be rendered to
	 * front-end (including anonymous) visitors.
	 *
	 * @param int  $template_id Selected template id.
	 * @param bool $with_css    Pass-through to Frontend::get_builder_content().
	 * @param bool $for_display Use get_builder_content_for_display() instead (Offcanvas et al.).
	 *
	 * @return string Rendered content, or '' when the id is not a published template.
	 */
	public static function eael_render_published_template( $template_id, $with_css = true, $for_display = false ) {
		if ( ! static::is_elementor_publish_template( $template_id ) ) {
			return '';
		}

		if ( $for_display ) {
			return Plugin::$instance->frontend->get_builder_content_for_display( $template_id );
		}

		return Plugin::$instance->frontend->get_builder_content( $template_id, $with_css );
	}

	public static function eael_validate_product_statuses( $statuses, $context = '' ) {
		$statuses = array_filter( array_map( 'sanitize_key', (array) $statuses ) );

		if ( current_user_can( 'edit_others_products' ) ) {
			$allowed = [ 'publish', 'draft', 'pending', 'future', 'private' ];
		} else {
			$allowed = [ 'publish' ];
		}

		$statuses = array_values( array_intersect( $statuses, $allowed ) );

		return empty( $statuses ) ? [ 'publish' ] : $statuses;
	}

	/**
	 * eael_wpml_translate_media
	 *
	 * Resolve an Elementor MEDIA control value (image/video) to its
	 * WPML-translated attachment so the correct media is shown per language.
	 * Safe to call when WPML / WPML Media Translation is inactive — the
	 * `wpml_object_id` filter simply returns the original id unchanged.
	 *
	 * @param array $media Elementor MEDIA control value (expects 'id' and 'url').
	 *
	 * @return array The media array with translated 'id' and 'url' when available.
	 */
	public static function eael_wpml_translate_media( $media ) {
		if ( ! is_array( $media ) || empty( $media['id'] ) ) {
			return $media;
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		$translated_id = apply_filters( 'wpml_object_id', $media['id'], 'attachment', true );

		if ( $translated_id && (int) $translated_id !== (int) $media['id'] ) {
			$media['id']  = $translated_id;
			$media['url'] = wp_get_attachment_url( $translated_id );
		}

		return $media;
	}

	/**
	 * Get the alt text for a media control value.
	 *
	 * Elementor stores alt text in two different places depending on how the image was
	 * added: media library images keep it in the `_wp_attachment_image_alt` post meta,
	 * while "Insert from URL" images have no attachment and carry it in the control
	 * value's own `alt` key. Reading the post meta alone therefore drops the alt text
	 * for every externally hosted image.
	 *
	 * Deliberately narrower than `Control_Media::get_image_alt()` for attachments: that
	 * helper falls back to the attachment's excerpt and then its title when the alt meta
	 * is empty, which would rewrite the alt text of library images that are already
	 * rendering correctly. Only the "Insert from URL" gap is closed here, so output for
	 * every image that works today stays byte-for-byte identical.
	 *
	 * @param array  $image    Media control value, e.g. `[ 'id' => 42, 'url' => '...', 'alt' => '...' ]`.
	 * @param string $fallback Used when no alt text is stored anywhere.
	 *
	 * @return string Unescaped alt text; escape at the point of output.
	 */
	public static function get_image_alt( $image, $fallback = '' ) {
		if ( ! is_array( $image ) ) {
			return $fallback;
		}

		if ( ! empty( $image['id'] ) ) {
			$alt = get_post_meta( $image['id'], '_wp_attachment_image_alt', true );
		} else {
			// Delegated so we keep following Elementor if it moves where the alt text of a
			// URL-inserted image lives. Its return value has already been through esc_attr(),
			// so decode it: escaping it again would render "Jane's photo" as
			// "Jane&amp;#039;s photo" at the call sites, which all escape on output.
			$alt = wp_specialchars_decode( Control_Media::get_image_alt( $image ), ENT_QUOTES );
		}

		return '' !== $alt ? $alt : $fallback;
	}

	/**
	 * Whether a control id is already registered on a widget's control stack.
	 *
	 * Lets shared control helpers stay idempotent: registering the same id twice makes
	 * Elementor emit a `_doing_it_wrong()` notice and silently drop the second control.
	 *
	 * @param \Elementor\Controls_Stack $wb         Widget/controls-stack instance.
	 * @param string                    $control_id Control id to look for.
	 *
	 * @return bool
	 */
	public static function eael_control_exists( $wb, $control_id ) {
		if ( ! $wb instanceof \Elementor\Controls_Stack ) {
			return false;
		}

		$stack = Plugin::$instance->controls_manager->get_element_stack( $wb );

		return is_array( $stack ) && isset( $stack['controls'][ $control_id ] );
	}

	/**
	 * Renders an admin notice when ACF is not installed/activated.
	 * Ported for ACF Repeater data-source support (Feature List, etc.).
	 *
	 * A widget may need this notice in more than one section (e.g. Advanced Accordion,
	 * where EA Pro adds a second ACF source for the media layout). Pass a distinct
	 * control id as an optional third argument in that case — reusing the default id
	 * makes Elementor bail out with "Cannot redeclare control with same name" and drops
	 * the second notice.
	 *
	 * The third argument is deliberately NOT in the signature: EA Pro's
	 * `Pro\Classes\Helper` extends this class and overrides this method with the
	 * two-argument signature. PHP requires a child method to declare every parameter
	 * the parent declares — optional ones included — so adding a third parameter here
	 * fatals every site running an older Pro build. Read it via func_get_args() so the
	 * inherited signature stays two arguments wide.
	 *
	 * @param \Elementor\Widget_Base $wb        Widget instance.
	 * @param array                  $condition Elementor control condition array.
	 *
	 * @internal param string $control_id Optional third arg: control id for the notice.
	 */
	public static function eael_acf_notice_controls( $wb, $condition ) {
		$args       = func_get_args();
		$control_id = isset( $args[2] ) && is_string( $args[2] ) && '' !== $args[2] ? $args[2] : 'eael_acf_notice_controls';

		if ( self::eael_control_exists( $wb, $control_id ) ) {
			return;
		}

		if ( ! function_exists( 'acf_get_field_groups' ) ) {
			$wb->add_control(
				$control_id,
				[
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => __( '<strong>Advanced Custom Fields (ACF)</strong> is not installed/activated on your site. Please install and activate <a href="plugin-install.php?s=advanced-custom-fields&tab=search&type=term" target="_blank">ACF</a> first.', 'essential-addons-for-elementor-lite' ),
					'content_classes' => 'eael-warning',
					'condition'       => $condition,
				]
			);
		}
	}

	/**
	 * Returns a SELECT-ready options map of every ACF repeater field across all field groups.
	 *
	 * @return array [ '' => 'Select Repeater Field', field_name => 'Label (Group Title)', ... ]
	 */
	public static function eael_get_acf_repeater_options() {
		$acf_repeater_options = [ '' => esc_html__( 'Select Repeater Field', 'essential-addons-for-elementor-lite' ) ];

		if ( function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' ) ) {
			$field_groups = acf_get_field_groups();
			foreach ( $field_groups as $group ) {
				$fields = acf_get_fields( $group['key'] );
				if ( ! is_array( $fields ) ) {
					continue;
				}
				foreach ( $fields as $field ) {
					if ( 'repeater' !== $field['type'] ) {
						continue;
					}
					$acf_repeater_options[ $field['name'] ] = $field['label'] . ' (' . $group['title'] . ')';
				}
			}
		}

		return $acf_repeater_options;
	}

	/**
	 * Returns, per ACF repeater field, a SELECT-ready options map of its sub-fields.
	 *
	 * @return array [ repeater_field_name => [ '' => 'Select', sub_field_name => sub_field_label, ... ], ... ]
	 */
	public static function eael_get_acf_repeater_sub_fields() {
		$acf_sub_fields_by_repeater = [];

		if ( function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' ) ) {
			$field_groups = acf_get_field_groups();
			foreach ( $field_groups as $group ) {
				$fields = acf_get_fields( $group['key'] );
				if ( ! is_array( $fields ) ) {
					continue;
				}
				foreach ( $fields as $field ) {
					if ( 'repeater' !== $field['type'] ) {
						continue;
					}
					$sub_field_options = [ '' => esc_html__( 'Select', 'essential-addons-for-elementor-lite' ) ];
					if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
						foreach ( $field['sub_fields'] as $sf ) {
							$sub_field_options[ $sf['name'] ] = $sf['label'];
						}
					}
					$acf_sub_fields_by_repeater[ $field['name'] ] = $sub_field_options;
				}
			}
		}

		return $acf_sub_fields_by_repeater;
	}

	/**
	 * Cookie consent settings for a widget that loads YouTube or Vimeo players from
	 * JavaScript, or an empty array when no consent plugin asks for consent.
	 *
	 * Only the consent plugin is detected here. The visitor's choice is read in the
	 * browser (see src/js/view/_video-consent.js), so a cached page never carries
	 * another visitor's decision.
	 *
	 * @param string $widget   Widget slug, e.g. 'filterable-gallery' or 'sticky-video'.
	 * @param array  $settings Widget settings.
	 *
	 * @return array
	 */
	public static function eael_video_consent_settings( $widget, $settings ) {
		/**
		 * Filters whether a widget's YouTube and Vimeo players wait for cookie consent.
		 *
		 * Return [ 'required' => true ] (optionally with 'notice', 'unavailable' and
		 * 'button' texts) to turn the check on for a consent plugin other than Complianz.
		 * The browser side is decided by the eael.videoConsent.blocked JS filter.
		 *
		 * @param array  $consent  [ 'required' => true ] when Complianz is active, else [].
		 * @param string $widget   Widget slug.
		 * @param array  $settings Widget settings.
		 */
		$consent = apply_filters( 'eael/video-consent', defined( 'CMPLZ_VERSION' ) ? [ 'required' => true ] : [], $widget, $settings );

		if ( ! is_array( $consent ) || empty( $consent['required'] ) ) {
			return [];
		}

		// A lightbox closes for the consent banner, so the visitor opens the video again;
		// an inline player (Sticky Video) appears by itself once consent is given.
		$notice = 'filterable-gallery' === $widget
			? __( 'This video is blocked until you accept the matching cookies. Accept them in the consent settings, then open the video again.', 'essential-addons-for-elementor-lite' )
			: __( 'This video is blocked until you accept the matching cookies. It loads as soon as you accept them in the consent settings.', 'essential-addons-for-elementor-lite' );

		return array_merge(
			[
				'notice'      => $notice,
				'unavailable' => __( 'Cookie preferences are still loading. Please close this window and try again.', 'essential-addons-for-elementor-lite' ),
				'button'      => __( 'Manage consent', 'essential-addons-for-elementor-lite' ),
			],
			$consent,
			[ 'required' => true ]
		);
	}
}

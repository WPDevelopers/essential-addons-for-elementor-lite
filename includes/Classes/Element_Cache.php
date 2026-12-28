<?php

namespace Essential_Addons_Elementor\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Decides which EA widgets Elementor's Element Cache may store.
 *
 * Element Cache keeps one rendered copy of a document and prints it on every
 * later request. A widget that returns false from is_dynamic_content() is part
 * of that copy. That is right for fixed markup, and wrong for a render that
 * runs a shortcode, prints a nonce, or outputs a sidebar, a post loop or another
 * Elementor document: that output belongs to the current request.
 *
 * Settings alone do not tell which case applies, so this class watches the
 * render while Elementor builds the copy. When an EA widget does any of the
 * above, its markup is replaced with the [elementor-element] placeholder that
 * Elementor itself uses for dynamic widgets. The placeholder is rendered on
 * every request. All other widgets stay cached.
 *
 * It also keeps shortcodes in EA widgets as typed text when Elementor writes the
 * plain-text version of a page to post_content, as Elementor's own Text Editor
 * and Shortcode widgets do.
 */
class Element_Cache {

	/**
	 * The filter Elementor turns on while it builds the stored copy.
	 */
	const BUILD_FILTER = 'elementor/element/should_render_shortcode';

	/**
	 * Elements being printed, outermost first.
	 *
	 * @var array[]
	 */
	private static $frames = [];

	/**
	 * Widgets whose content is being rendered, outermost first.
	 *
	 * @var array[]
	 */
	private static $renders = [];

	/**
	 * Register the hooks.
	 */
	public static function init() {
		add_action( 'elementor/frontend/before_render', [ __CLASS__, 'start_element' ], PHP_INT_MIN );
		add_action( 'elementor/frontend/after_render', [ __CLASS__, 'end_element' ], PHP_INT_MAX );
		add_action( 'elementor/widget/before_render_content', [ __CLASS__, 'start_content' ], PHP_INT_MIN );

		add_filter( 'pre_do_shortcode_tag', [ __CLASS__, 'filter_shortcode' ], PHP_INT_MAX, 4 );
		add_filter( 'nonce_life', [ __CLASS__, 'filter_nonce_life' ], PHP_INT_MAX );
		add_action( 'dynamic_sidebar_before', [ __CLASS__, 'mark_dynamic' ], 10, 0 );
		add_action( 'the_post', [ __CLASS__, 'mark_dynamic' ], 10, 0 );
		add_action( 'elementor/frontend/before_get_builder_content', [ __CLASS__, 'mark_dynamic' ], 10, 0 );
	}

	/**
	 * An element starts printing.
	 *
	 * @param \Elementor\Element_Base $element Element instance.
	 */
	public static function start_element( $element ) {
		$building = self::is_building();
		$watched  = $building && self::is_ea_widget( $element );

		self::$frames[] = [
			'element'  => $element,
			'building' => $building,
			'watched'  => $watched,
			'dynamic'  => false,
			'data'     => $watched ? $element->get_raw_data() : null,
			'level'    => ob_get_level(),
		];

		if ( $watched ) {
			ob_start();
		}
	}

	/**
	 * An element finished printing.
	 *
	 * @param \Elementor\Element_Base $element Element instance.
	 */
	public static function end_element( $element ) {
		$frame   = null;
		$dynamic = false;

		while ( self::$frames ) {
			$frame   = array_pop( self::$frames );
			$dynamic = $dynamic || $frame['dynamic'];

			if ( $frame['element'] === $element ) {
				break;
			}

			// An element that started inside this one and never finished.
			if ( $frame['watched'] && ob_get_level() > $frame['level'] ) {
				ob_end_flush();
			}

			$frame = null;
		}

		if ( ! $frame || ! $frame['building'] ) {
			return;
		}

		// A document printed inside this element turns the build filter off when it
		// is done. The elements that follow still belong to the outer build.
		if ( ! self::is_building() ) {
			add_filter( self::BUILD_FILTER, '__return_true' );
		}

		if ( ! $frame['watched'] ) {
			return;
		}

		$html = ob_get_clean();

		if ( $dynamic ) {
			$html = self::get_placeholder( $frame['data'] );
		}

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup printed by the widget, or the placeholder built below.
	}

	/**
	 * A widget starts rendering its content.
	 *
	 * @param \Elementor\Widget_Base $widget Widget instance.
	 */
	public static function start_content( $widget ) {
		self::drop_finished_renders();

		self::$renders[] = [
			'is_ea' => self::is_ea_widget( $widget ),
			'level' => ob_get_level(),
		];
	}

	/**
	 * Decide what a shortcode returns before it runs.
	 *
	 * @param false|string $output Short-circuit value. False runs the shortcode.
	 * @param string       $tag    Shortcode name.
	 * @param array|string $attr   Shortcode attributes.
	 * @param array        $match  Regular expression match. The first item is the shortcode as typed.
	 *
	 * @return false|string
	 */
	public static function filter_shortcode( $output, $tag = '', $attr = [], $match = [] ) {
		if ( self::is_saving_plain_text() ) {
			// A template printed for the plain text can build its own stored copy.
			self::mark_dynamic();

			// Elementor's own placeholder is not something a person typed.
			if ( 'elementor-element' !== $tag && isset( $match[0] ) && self::is_rendering_ea_widget() ) {
				return $match[0];
			}

			return $output;
		}

		if ( self::mark_dynamic() ) {
			// This render is replaced with a placeholder, so the shortcode would run twice.
			return '';
		}

		return $output;
	}

	/**
	 * A nonce is being created or checked.
	 *
	 * @param int $life Nonce lifetime in seconds.
	 *
	 * @return int
	 */
	public static function filter_nonce_life( $life ) {
		self::mark_dynamic();

		return $life;
	}

	/**
	 * Keep the EA widget that is printing now out of the stored copy.
	 *
	 * @return bool Whether an EA widget is printing for the stored copy.
	 */
	public static function mark_dynamic() {
		$last = count( self::$frames ) - 1;

		if ( $last < 0 || ! self::$frames[ $last ]['watched'] ) {
			return false;
		}

		self::$frames[ $last ]['dynamic'] = true;

		return true;
	}

	/**
	 * Whether Elementor is building the stored copy.
	 *
	 * @return bool
	 */
	private static function is_building() {
		return false !== has_filter( self::BUILD_FILTER, '__return_true' );
	}

	/**
	 * Whether Elementor is writing the plain-text version of a page to post_content.
	 *
	 * It removes dynamic tags from the settings for that, and for nothing else.
	 *
	 * @return bool
	 */
	private static function is_saving_plain_text() {
		if ( ! class_exists( '\Elementor\Plugin', false ) || empty( \Elementor\Plugin::$instance->dynamic_tags ) ) {
			return false;
		}

		return 'remove' === \Elementor\Plugin::$instance->dynamic_tags->get_parsing_mode();
	}

	/**
	 * Whether an EA widget is rendering now, or a widget printed inside one.
	 *
	 * The second case is a saved template or a sidebar that an EA widget shows.
	 *
	 * @return bool
	 */
	private static function is_rendering_ea_widget() {
		self::drop_finished_renders();

		return in_array( true, array_column( self::$renders, 'is_ea' ), true );
	}

	/**
	 * Forget the widgets that finished rendering.
	 *
	 * Elementor has no hook for a widget that renders nothing. Each render runs in
	 * its own output buffer, so a render is over once that buffer is closed.
	 */
	private static function drop_finished_renders() {
		$level = ob_get_level();

		while ( self::$renders && end( self::$renders )['level'] >= $level ) {
			array_pop( self::$renders );
		}
	}

	/**
	 * Whether the element is a widget of Essential Addons Lite or Pro.
	 *
	 * @param mixed $element Element instance.
	 *
	 * @return bool
	 */
	private static function is_ea_widget( $element ) {
		return $element instanceof \Elementor\Widget_Base && 0 === strpos( get_class( $element ), 'Essential_Addons_Elementor\\' );
	}

	/**
	 * The placeholder Elementor prints for a dynamic widget.
	 *
	 * @see \Elementor\Element_Base::print_element()
	 *
	 * @param array $data Raw element data.
	 *
	 * @return string
	 */
	private static function get_placeholder( $data ) {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Elementor hook.
		$unique_id = apply_filters( 'elementor/element_cache/unique_id', '' );

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The format Elementor reads.
		$encoded = base64_encode( wp_json_encode( $data ) );

		return '[elementor-element k="' . esc_attr( $unique_id ) . '" data="' . esc_attr( $encoded ) . '"]';
	}
}

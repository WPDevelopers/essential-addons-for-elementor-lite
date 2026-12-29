<?php
/**
 * Seed the pages of specs/element-cache.spec.ts.
 *
 * `[eael_e2e_user]` comes from tests/e2e/mu-plugins/e2e-element-cache.php.
 *
 * Usage: wp eval-file seed-element-cache.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shortcode = '[eael_e2e_user]';

$widget = function ( $type, $settings ) {
	static $count = 0;

	return [
		'id'         => substr( md5( 'eael-e2e-element-cache-' . ( ++$count ) ), 0, 7 ),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => [],
	];
};

$create = function ( $slug, $widgets, $save = false ) {
	$existing = get_page_by_path( $slug );
	if ( $existing ) {
		wp_delete_post( $existing->ID, true );
	}

	$id = wp_insert_post( [
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Element Cache ' . $slug,
		'post_name'   => $slug,
	] );

	$data = [
		[
			'id'       => substr( md5( $slug ), 0, 7 ),
			'elType'   => 'container',
			'settings' => [],
			'elements' => $widgets,
		],
	];

	if ( $save ) {
		// Save the way the editor does, so Elementor writes post_content too.
		$document = \Elementor\Plugin::$instance->documents->get( $id, false );
		$document->set_is_built_with_elementor( true );
		$document->save( [
			'elements' => $data,
			'settings' => [ 'post_status' => 'publish' ],
		] );
	} else {
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
		update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
	}

	echo "    Created: /{$slug}/ (ID: {$id})\n";
};

$admins = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
wp_set_current_user( (int) $admins[0] );

// One page per widget that runs shortcodes in its text.
$widgets = [
	'adv-tabs'           => [ 'eael-adv-tabs', [ 'eael_adv_tabs_tab' => [
		[ '_id' => 'aaaaaa1', 'eael_adv_tabs_tab_title' => 'One', 'eael_adv_tabs_tab_content' => 'Plain' ],
		[ '_id' => 'aaaaaa2', 'eael_adv_tabs_tab_title' => 'Two', 'eael_adv_tabs_tab_content' => $shortcode ],
	] ] ],
	'adv-accordion'      => [ 'eael-adv-accordion', [ 'eael_adv_accordion_tab' => [
		[ '_id' => 'aaaaaa1', 'eael_adv_accordion_tab_title' => 'One', 'eael_adv_accordion_tab_content' => $shortcode ],
	] ] ],
	'tooltip'            => [ 'eael-tooltip', [ 'eael_tooltip_type' => 'shortcode', 'eael_tooltip_shortcode_content' => $shortcode ] ],
	'info-box'           => [ 'eael-info-box', [ 'eael_infobox_text' => $shortcode ] ],
	'flip-box'           => [ 'eael-flip-box', [ 'eael_flipbox_front_text' => $shortcode, 'eael_flipbox_back_text' => $shortcode ] ],
	'testimonial'        => [ 'eael-testimonial', [ 'eael_testimonial_description' => $shortcode ] ],
	'dual-color-heading' => [ 'eael-dual-color-header', [ 'eael_dch_subtext' => $shortcode ] ],
	'interactive-circle' => [ 'eael-interactive-circle', [ 'eael_interactive_circle_item' => [
		[ '_id' => 'aaaaaa1', 'eael_interactive_circle_btn_title' => 'One', 'eael_interactive_circle_item_content' => $shortcode ],
	] ] ],
	'data-table'         => [ 'eael-data-table', [ 'eael_data_table_content_rows' => [
		[ '_id' => 'aaaaaa1', 'eael_data_table_content_row_type' => 'row' ],
		[ '_id' => 'aaaaaa2', 'eael_data_table_content_row_type' => 'col', 'eael_data_table_content_type' => 'textarea', 'eael_data_table_content_row_title' => $shortcode ],
	] ] ],
	'image-accordion'    => [ 'eael-image-accordion', [ 'eael_img_accordions' => [
		[ '_id' => 'aaaaaa1', 'eael_accordion_tittle' => 'One', 'eael_accordion_content' => $shortcode ],
	] ] ],
	'filterable-gallery' => [ 'eael-filterable-gallery', [ 'eael_fg_gallery_items' => [
		[ '_id' => 'aaaaaa1', 'eael_fg_gallery_item_name' => 'One', 'eael_fg_gallery_item_content' => $shortcode ],
	] ] ],
	// The widget's own "Cache Settings" is set to Active.
	'cache-active'       => [ 'eael-info-box', [ 'eael_infobox_text' => $shortcode, '_element_cache' => 'no' ] ],
];

foreach ( $widgets as $name => $args ) {
	$create( 'element-cache-' . $name, [ $widget( $args[0], $args[1] ) ] );
}

// Advanced Accordion that lists posts.
foreach ( get_posts( [ 'post_type' => 'post', 'title' => 'EA E2E element cache', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] ) as $old_id ) {
	wp_delete_post( $old_id, true );
}
$listed_id = wp_insert_post( [
	'post_type'    => 'post',
	'post_status'  => 'publish',
	'post_title'   => 'EA E2E element cache',
	'post_content' => 'Listed ' . $shortcode,
] );
$create( 'element-cache-accordion-posts', [
	$widget( 'eael-adv-accordion', [
		'eael_adv_accordion_content_source'    => 'dynamic',
		'eael_adv_accordion_show_full_content' => 'yes',
		'post_type'                            => 'by_id',
		'posts_ids'                            => [ $listed_id ],
	] ),
] );

// Widgets with no shortcode in their text stay in the stored copy.
$create( 'element-cache-fixed', [
	$widget( 'eael-info-box', [ 'eael_infobox_title' => 'Fixed title', 'eael_infobox_text' => 'Fixed text' ] ),
	$widget( 'eael-testimonial', [ 'eael_testimonial_description' => 'Fixed quote' ] ),
] );

$create( 'element-cache-saved', [ $widget( 'eael-info-box', [ 'eael_infobox_text' => 'Findable words ' . $shortcode ] ) ], true );

// Advanced Tabs that show a saved template, saved the same way.
foreach ( get_posts( [ 'post_type' => 'elementor_library', 'title' => 'EA E2E element cache template', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] ) as $old_id ) {
	wp_delete_post( $old_id, true );
}
$template_id = wp_insert_post( [
	'post_type'   => 'elementor_library',
	'post_status' => 'publish',
	'post_title'  => 'EA E2E element cache template',
] );
update_post_meta( $template_id, '_elementor_edit_mode', 'builder' );
update_post_meta( $template_id, '_elementor_template_type', 'section' );
update_post_meta( $template_id, '_elementor_version', ELEMENTOR_VERSION );
update_post_meta( $template_id, '_elementor_data', wp_slash( wp_json_encode( [
	[
		'id'       => 'eceacet',
		'elType'   => 'container',
		'settings' => [],
		'elements' => [ $widget( 'text-editor', [ 'editor' => 'Template words ' . $shortcode ] ) ],
	],
] ) ) );
wp_set_object_terms( $template_id, 'section', 'elementor_library_type' );

$create( 'element-cache-saved-template', [
	$widget( 'eael-adv-tabs', [
		'eael_adv_tabs_tab' => [
			[ '_id' => 'aaaaaa1', 'eael_adv_tabs_tab_title' => 'One', 'eael_adv_tabs_text_type' => 'template', 'eael_primary_templates' => $template_id ],
		],
	] ),
], true );

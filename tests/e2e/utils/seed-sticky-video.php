<?php
/**
 * Seeds the Sticky Video test posts.
 *
 * The posts are written by a Contributor through Elementor's own document save, so the
 * content goes through the same filtering as content saved in the editor by that role.
 * An Administrator then publishes them.
 *
 * Run with: wp eval-file seed-sticky-video.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eael_e2e_video = '/eael-e2e-sample.mp4';

/**
 * A Sticky Video widget element.
 */
$eael_e2e_widget = function ( $id, array $settings ) use ( $eael_e2e_video ) {
	return [
		'id'         => $id,
		'elType'     => 'widget',
		'widgetType' => 'eael-sticky-video',
		'settings'   => array_merge(
			[
				'eael_video_source'    => 'self_hosted',
				'eaelsv_link_external' => 'yes',
				'eaelsv_external_url'  => $eael_e2e_video,
				'eaelsv_loop'          => 'yes',
			],
			$settings
		),
		'elements'   => [],
	];
};

$eael_e2e_text = function ( $id, $html ) {
	return [
		'id'         => $id,
		'elType'     => 'widget',
		'widgetType' => 'text-editor',
		'settings'   => [ 'editor' => $html ],
		'elements'   => [],
	];
};

$eael_e2e_spacer = [
	'id'         => 'sv0000sp',
	'elType'     => 'widget',
	'widgetType' => 'spacer',
	'settings'   => [ 'space' => [ 'unit' => 'px', 'size' => 3000 ] ],
	'elements'   => [],
];

// Markup a Contributor can type into a text widget. It reuses the player id of the widget
// below it and copies the widget's wrapper attributes.
$eael_e2e_mark   = '&lt;img src=x onerror=&quot;document.documentElement.setAttribute(&#39;data-eael-e2e-probe&#39;,&#39;1&#39;)&quot;&gt;';
$eael_e2e_config = '{&quot;controls&quot;:&quot;&lt;img src=x onerror=document.documentElement.setAttribute(\&quot;data-eael-e2e-probe\&quot;,\&quot;1\&quot;)&gt;&quot;}';
$eael_e2e_track  = '<track kind="captions" srclang="en" label="' . $eael_e2e_mark . '" src="/eael-e2e-sample.vtt">';
$eael_e2e_markup =
	'<video id="eaelsv-player-sv000004" class="eael-e2e-same-id" controls data-plyr-config="' . $eael_e2e_config . '">' . $eael_e2e_track . '</video>' .
	'<div class="elementor-element elementor-widget elementor-widget-eael-sticky-video eael-e2e-copy" data-id="sv0000cc" data-element_type="widget" data-widget_type="eael-sticky-video.default">' .
	'<div class="eael-sticky-video-wrapper"><div class="eael-sticky-video-player2" data-sticky="yes" data-position="bottom-right" data-sheight="169" data-swidth="300" data-autoplay="no" data-overlay="no">' .
	'<video id="eaelsv-player-sv0000cc" controls data-plyr-config="' . $eael_e2e_config . '">' . $eael_e2e_track . '</video>' .
	'</div></div></div>';

$eael_e2e_posts = [
	'sticky-video-test'          => [ $eael_e2e_widget( 'sv000001', [] ), $eael_e2e_spacer ],
	'sticky-video-overlay-test'  => [
		$eael_e2e_widget(
			'sv000002',
			[
				'eaelsv_overlay_options' => 'yes',
				'eaelsv_overlay_image'   => [ 'url' => includes_url( 'images/media/video.png' ), 'id' => '' ],
			]
		),
	],
	'sticky-video-autoplay-test' => [ $eael_e2e_widget( 'sv000003', [ 'eaelsv_autopaly' => 'yes' ] ) ],
	'sticky-video-markup-test'   => [ $eael_e2e_text( 'sv0000tx', $eael_e2e_markup ), $eael_e2e_widget( 'sv000004', [] ) ],
	'sticky-video-youtube-test'  => [ $eael_e2e_widget( 'sv000005', [ 'eael_video_source' => 'youtube' ] ) ],
	'sticky-video-vimeo-test'    => [ $eael_e2e_widget( 'sv000006', [ 'eael_video_source' => 'vimeo' ] ) ],
	// Cookie consent (#1095): the CSS class turns the consent marker on, see mu-plugins/e2e-setup.php.
	'sticky-video-consent-youtube-test'  => [ $eael_e2e_widget( 'sv000007', [ 'eael_video_source' => 'youtube', '_css_classes' => 'eael-e2e-video-consent' ] ), $eael_e2e_spacer ],
	'sticky-video-consent-overlay-test'  => [
		$eael_e2e_widget(
			'sv000008',
			[
				'eael_video_source'      => 'youtube',
				'_css_classes'           => 'eael-e2e-video-consent',
				'eaelsv_overlay_options' => 'yes',
				'eaelsv_overlay_image'   => [ 'url' => includes_url( 'images/media/video.png' ), 'id' => '' ],
			]
		),
	],
	'sticky-video-consent-autoplay-test' => [ $eael_e2e_widget( 'sv000009', [ 'eael_video_source' => 'youtube', '_css_classes' => 'eael-e2e-video-consent', 'eaelsv_autopaly' => 'yes' ] ) ],
	'sticky-video-consent-vimeo-test'    => [ $eael_e2e_widget( 'sv000010', [ 'eael_video_source' => 'vimeo', '_css_classes' => 'eael-e2e-video-consent' ] ) ],
];

$eael_e2e_author = get_user_by( 'login', 'eael_e2e_contributor' );
$eael_e2e_author = $eael_e2e_author ? $eael_e2e_author->ID : wp_insert_user(
	[
		'user_login' => 'eael_e2e_contributor',
		'user_pass'  => 'password',
		'user_email' => 'eael-e2e-contributor@example.org',
		'role'       => 'contributor',
	]
);
$eael_e2e_admin  = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
$eael_e2e_admin  = (int) $eael_e2e_admin[0];

foreach ( $eael_e2e_posts as $slug => $widgets ) {
	wp_set_current_user( $eael_e2e_admin );

	foreach ( get_posts( [ 'name' => $slug, 'post_type' => 'post', 'post_status' => 'any', 'fields' => 'ids' ] ) as $existing ) {
		wp_delete_post( $existing, true );
	}

	wp_set_current_user( $eael_e2e_author );

	$post_id = wp_insert_post(
		[
			'post_type'   => 'post',
			'post_title'  => ucwords( str_replace( '-', ' ', $slug ) ),
			'post_name'   => $slug,
			'post_status' => 'draft',
			'post_author' => $eael_e2e_author,
		]
	);

	update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $post_id, '_elementor_template_type', 'wp-post' );

	$saved = \Elementor\Plugin::$instance->documents->get( $post_id, false )->save(
		[
			'elements' => [
				[
					'id'       => substr( md5( $slug ), 0, 7 ),
					'elType'   => 'container',
					'settings' => [],
					'elements' => $widgets,
				],
			],
		]
	);

	if ( ! $saved ) {
		WP_CLI::error( "Could not save /$slug/ as a Contributor." );
	}

	wp_set_current_user( $eael_e2e_admin );
	wp_update_post( [ 'ID' => $post_id, 'post_status' => 'publish', 'post_name' => $slug ] );

	WP_CLI::log( "    Created: /$slug/ (ID: $post_id)" );
}

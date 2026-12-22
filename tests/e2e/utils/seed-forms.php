<?php
/**
 * Seed the form-integration test pages.
 *
 * Creates one form per installed form plugin and an Elementor page that shows it
 * through the matching EA widget. Forms are created on every run because their IDs
 * have to be written into the page data. Plugins that are not active are skipped,
 * and so are their specs.
 *
 * Usage: wp eval-file seed-forms.php <templates-dir>
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eael_e2e_template_dir = isset( $args[0] ) ? rtrim( $args[0], '/' ) : dirname( __DIR__ ) . '/templates';

/**
 * Create (or replace) an Elementor page from a template with a form ID in it.
 */
$eael_e2e_create_page = function ( $title, $slug, $template, $form_id ) use ( $eael_e2e_template_dir ) {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing ) {
		wp_delete_post( $existing->ID, true );
	}

	$data = file_get_contents( $eael_e2e_template_dir . '/' . $template );
	$data = str_replace( '__FORM_ID__', (string) $form_id, $data );

	$page_id = wp_insert_post(
		[
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => $title,
			'post_name'   => $slug,
		]
	);

	update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $page_id, '_elementor_version', '3.25.0' );
	update_post_meta( $page_id, '_elementor_data', wp_slash( $data ) );

	echo "    Created: /{$slug}/ (ID: {$page_id}, form: {$form_id})\n";
};

/**
 * Delete earlier copies of a seeded form post.
 */
$eael_e2e_delete_posts = function ( $post_type, $title ) {
	foreach ( get_posts( [ 'post_type' => $post_type, 'title' => $title, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] ) as $id ) {
		wp_delete_post( $id, true );
	}
};

// Contact Form 7: required checkbox, so a successful send proves `name="…[]"` fields still submit.
if ( class_exists( 'WPCF7_ContactForm' ) ) {
	$eael_e2e_delete_posts( 'wpcf7_contact_form', 'EA E2E CF7' );

	$form = WPCF7_ContactForm::get_template( [ 'title' => 'EA E2E CF7' ] );
	$form->set_properties(
		[
			'form'                => implode(
				"\n",
				[
					'<label> Your name [text* your-name] </label>',
					'<label> Your email [email* your-email] </label>',
					'[checkbox* your-topics "Alpha" "Beta"]',
					'<label> Your message [textarea your-message] </label>',
					'[submit "Submit"]',
				]
			),
			'additional_settings' => 'skip_mail: on',
		]
	);
	$form->save();

	$eael_e2e_create_page( 'Contact Form 7 Test', 'contact-form-7-test', 'contact-form-7.json', $form->id() );
}

// weForms: the message field is filled from the `eael_e2e_msg` query parameter.
if ( function_exists( 'weforms' ) ) {
	$eael_e2e_delete_posts( 'wpuf_contact_form', 'EA E2E weForms' );

	$cond = [
		'condition_status' => 'no',
		'cond_field'       => [],
		'cond_operator'    => [ '=' ],
		'cond_option'      => [ '- select -' ],
		'cond_logic'       => 'all',
	];

	$form_id = weforms()->form->create(
		'EA E2E weForms',
		[
			[
				'template'    => 'name_field',
				'name'        => 'name',
				'label'       => 'Name',
				'required'    => 'yes',
				'is_meta'     => 'yes',
				'format'      => 'first-last',
				'first_name'  => [ 'placeholder' => '', 'default' => '', 'sub' => 'First' ],
				'middle_name' => [ 'placeholder' => '', 'default' => '', 'sub' => 'Middle' ],
				'last_name'   => [ 'placeholder' => '', 'default' => '', 'sub' => 'Last' ],
				'inline'      => 'yes',
				'hide_subs'   => false,
				'wpuf_cond'   => $cond,
			],
			[
				'template'  => 'email_address',
				'name'      => 'email',
				'label'     => 'Email Address',
				'required'  => 'yes',
				'is_meta'   => 'yes',
				'default'   => '',
				'wpuf_cond' => $cond,
			],
			[
				'template'  => 'textarea_field',
				'name'      => 'message',
				'label'     => 'Message',
				'required'  => 'no',
				'is_meta'   => 'yes',
				'default'   => '',
				'rows'      => 5,
				'cols'      => 25,
				'rich'      => 'no',
				'dynamic'   => [ 'status' => 'yes', 'param_name' => 'eael_e2e_msg' ],
				'wpuf_cond' => $cond,
			],
		]
	);

	update_post_meta( $form_id, 'wpuf_form_settings', weforms_get_default_form_settings() );
	update_post_meta( $form_id, 'notifications', [] );

	$eael_e2e_create_page( 'weForms Test', 'weforms-test', 'weforms.json', $form_id );
}

// Caldera Forms: starter contact template (first/last name, email, comments).
if ( class_exists( 'Caldera_Forms_Forms' ) ) {
	foreach ( Caldera_Forms_Forms::get_forms( true ) as $id => $config ) {
		if ( isset( $config['name'] ) && 'EA E2E Caldera' === $config['name'] ) {
			Caldera_Forms_Forms::delete_form( $id );
		}
	}

	require_once CFCORE_PATH . 'classes/admin.php';
	$form = Caldera_Forms_Forms::create_form(
		[
			'name'     => 'EA E2E Caldera',
			'template' => 'starter_contact_form',
		]
	);

	// No mail: a send failure would hide the success message the spec waits for.
	$form['mailer']['enable_mailer'] = 0;
	$form['mailer']['on_insert']     = 0;
	Caldera_Forms_Forms::save_form( $form );

	$eael_e2e_create_page( 'Caldera Form Test', 'caldera-form-test', 'caldera-form.json', $form['ID'] );
}

// Gravity Forms (commercial, so only when installed locally). Name and message
// accept dynamic population from `eael_e2e_name` / `eael_e2e_msg`.
if ( class_exists( 'GFAPI' ) ) {
	foreach ( GFAPI::get_forms( null ) as $existing ) {
		if ( 'EA E2E Gravity' === $existing['title'] ) {
			GFAPI::delete_form( $existing['id'] );
		}
	}

	$form_id = GFAPI::add_form(
		[
			'title'  => 'EA E2E Gravity',
			'button' => [ 'type' => 'text', 'text' => 'Submit' ],
			'fields' => [
				[ 'type' => 'text', 'id' => 1, 'label' => 'Name', 'allowsPrepopulate' => true, 'inputName' => 'eael_e2e_name' ],
				[ 'type' => 'email', 'id' => 2, 'label' => 'Email', 'isRequired' => true ],
				[ 'type' => 'checkbox', 'id' => 4, 'label' => 'Topics', 'choices' => [ [ 'text' => 'Alpha', 'value' => 'Alpha' ], [ 'text' => 'Beta', 'value' => 'Beta' ] ], 'inputs' => [ [ 'id' => '4.1', 'label' => 'Alpha' ], [ 'id' => '4.2', 'label' => 'Beta' ] ] ],
				[ 'type' => 'textarea', 'id' => 3, 'label' => 'Message', 'allowsPrepopulate' => true, 'inputName' => 'eael_e2e_msg' ],
			],
		]
	);

	if ( ! is_wp_error( $form_id ) ) {
		$eael_e2e_create_page( 'Gravity Form Test', 'gravity-form-test', 'gravity-form.json', $form_id );
	}
}

// WPForms: name and message default to the `eael_e2e_msg` query parameter; email is required.
if ( function_exists( 'wpforms' ) ) {
	$eael_e2e_delete_posts( 'wpforms', 'EA E2E WPForms' );

	// WPForms only creates and updates forms for a user who may manage them.
	wp_set_current_user( 1 );
	$form_id = wpforms()->form->add( 'EA E2E WPForms', [], [ 'template' => 'blank' ] );

	if ( $form_id ) {
		$default = '{query_var key="eael_e2e_msg"}';

		wpforms()->form->update(
			$form_id,
			[
				'id'       => $form_id,
				'field_id' => 4,
				'fields'   => [
					1 => [ 'id' => '1', 'type' => 'text', 'label' => 'Name', 'default_value' => $default ],
					3 => [ 'id' => '3', 'type' => 'email', 'label' => 'Email', 'required' => '1' ],
					2 => [ 'id' => '2', 'type' => 'textarea', 'label' => 'Message', 'default_value' => $default ],
				],
				'settings' => [
					'form_title'  => 'EA E2E WPForms',
					'submit_text' => 'Submit',
					'ajax_submit' => '1',
				],
			]
		);

		$eael_e2e_create_page( 'WPForms Test', 'wpforms-test', 'wpforms.json', $form_id );
	}
}

// Fluent Forms: text, textarea and hidden fields default to the `eael_e2e_msg` query parameter.
if ( function_exists( 'wpFluent' ) && class_exists( '\FluentForm\App\Models\Form' ) ) {
	foreach ( wpFluent()->table( 'fluentform_forms' )->where( 'title', 'EA E2E Fluent' )->get() as $existing ) {
		wpFluent()->table( 'fluentform_form_meta' )->where( 'form_id', $existing->id )->delete();
		wpFluent()->table( 'fluentform_forms' )->where( 'id', $existing->id )->delete();
	}

	$default    = '{get.eael_e2e_msg}';
	$no_rules   = [ 'required' => [ 'value' => false, 'message' => '' ] ];
	$field_base = [ 'container_class' => '', 'label_placement' => '', 'help_message' => '', 'validation_rules' => $no_rules, 'conditional_logics' => [] ];
	$fields     = [
		'fields'       => [
			[
				'index'          => 0,
				'element'        => 'input_text',
				'attributes'     => [ 'type' => 'text', 'name' => 'eael_name', 'value' => $default, 'id' => '', 'class' => '', 'placeholder' => '' ],
				'settings'       => $field_base + [ 'label' => 'Name' ],
				'editor_options' => [ 'template' => 'inputText' ],
				'uniqElKey'      => 'el_eael_name',
			],
			[
				'index'          => 1,
				'element'        => 'textarea',
				'attributes'     => [ 'name' => 'eael_message', 'value' => $default, 'id' => '', 'class' => '', 'placeholder' => '', 'rows' => 3, 'cols' => 2 ],
				'settings'       => $field_base + [ 'label' => 'Message' ],
				'editor_options' => [ 'template' => 'inputTextarea' ],
				'uniqElKey'      => 'el_eael_message',
			],
			[
				'index'          => 2,
				'element'        => 'input_hidden',
				'attributes'     => [ 'type' => 'hidden', 'name' => 'eael_hidden', 'value' => $default ],
				'settings'       => [ 'admin_field_label' => 'Hidden' ],
				'editor_options' => [ 'template' => 'inputHidden' ],
				'uniqElKey'      => 'el_eael_hidden',
			],
		],
		'submitButton' => [
			'uniqElKey'      => 'el_eael_submit',
			'element'        => 'button',
			'attributes'     => [ 'type' => 'submit', 'class' => '' ],
			'settings'       => [ 'align' => 'left', 'button_style' => 'default', 'container_class' => '', 'help_message' => '', 'background_color' => '', 'button_size' => 'md', 'color' => '', 'button_ui' => [ 'type' => 'default', 'text' => 'Submit', 'img_url' => '' ] ],
			'editor_options' => [ 'title' => 'Submit Button' ],
		],
	];

	$now     = current_time( 'mysql' );
	$form_id = wpFluent()->table( 'fluentform_forms' )->insertGetId(
		[
			'title'       => 'EA E2E Fluent',
			'status'      => 'published',
			'form_fields' => wp_json_encode( $fields ),
			'has_payment' => 0,
			'type'        => 'form',
			'created_by'  => 1,
			'created_at'  => $now,
			'updated_at'  => $now,
		]
	);

	wpFluent()->table( 'fluentform_form_meta' )->insert(
		[
			'form_id'  => $form_id,
			'meta_key' => 'formSettings', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'value'    => wp_json_encode( \FluentForm\App\Models\Form::getFormsDefaultSettings() ),
		]
	);

	$eael_e2e_create_page( 'Fluent Form Test', 'fluent-form-test', 'fluent-form.json', $form_id );
}

// Ninja Forms: text, textarea and hidden fields default to the `eael_e2e_msg` query parameter.
// Ninja Forms renders its fields in the browser from JSON in an inline script.
if ( function_exists( 'Ninja_Forms' ) ) {
	foreach ( Ninja_Forms()->form()->get_forms() as $existing ) {
		if ( 'EA E2E Ninja' === $existing->get_setting( 'title' ) ) {
			$existing->delete();
		}
	}

	$form = Ninja_Forms()->form()->get();
	$form->update_setting( 'title', 'EA E2E Ninja' );
	$form->save();
	$form_id = $form->get_id();

	$order = 0;
	foreach ( [ 'textbox' => 'eael_name', 'textarea' => 'eael_message', 'hidden' => 'eael_hidden', 'submit' => 'eael_submit' ] as $type => $key ) {
		$field    = Ninja_Forms()->form( $form_id )->field()->get();
		$settings = [ 'type' => $type, 'label' => $key, 'key' => $key, 'order' => ++$order, 'label_pos' => 'above' ];
		if ( 'submit' !== $type ) {
			$settings['default'] = '{querystring:eael_e2e_msg}';
		}
		$field->update_settings( $settings );
		$field->save();
	}

	// Ninja Forms reads forms from its cache option.
	if ( class_exists( 'WPN_Helper' ) && method_exists( 'WPN_Helper', 'build_nf_cache' ) ) {
		WPN_Helper::build_nf_cache( $form_id );
	}

	$eael_e2e_create_page( 'Ninja Form Test', 'ninja-form-test', 'ninja-form.json', $form_id );
}

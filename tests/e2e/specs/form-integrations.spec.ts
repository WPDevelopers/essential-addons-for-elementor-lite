/**
 * Form integration widgets — field text and submission
 *
 * Covers the EA widgets that print a form plugin's server-rendered markup:
 * Contact Form 7, weForms, Caldera Forms, Gravity Forms, WPForms, Fluent Forms
 * and Ninja Forms.
 *
 * - Text a form re-fills into its fields (after a failed no-JS submit, or from a
 *   query parameter) shows as typed, and bracket text in it stays plain text:
 *   the `[eael_e2e_probe]` shortcode from tests/e2e/mu-plugins must never render.
 * - Normal JS submission still works, including `name="…[]"` fields, and the
 *   plugin's inline scripts still run.
 *
 * Pages are seeded by tests/e2e/utils/seed-forms.php. A plugin that is not
 * installed has no page, and its tests are skipped.
 *
 * .wp-env.json pins WPForms 1.9.6 and Fluent Forms 6.2.17: later versions encode
 * brackets in filled-in values themselves, which would hide the widget's own encoding.
 * Ninja Forms keeps its field values in an inline script, so its tests also cover
 * bracket text inside <script>.
 */
import { test, expect, type Locator, type Page } from '@playwright/test';

const PROBE = '[eael_e2e_probe]';

// Passes the browser's type="email" check, fails WordPress is_email() on the server.
const SERVER_INVALID_EMAIL = 'e2e@invalid';

async function openOrSkip( page: Page, path: string ) {
	const response = await page.goto( path );
	test.skip( ! response || 404 === response.status(), `${ path } not seeded: form plugin not installed` );
}

async function expectProbeNotRendered( page: Page ) {
	await expect( page.locator( '.eael-e2e-probe' ) ).toHaveCount( 0 );
	expect( await page.content() ).not.toContain( 'EAEL_E2E_PROBE_RAN' );
}

/**
 * Submit a form with JavaScript off by pressing Enter in one of its text fields.
 * With scripts off, the theme leaves some submit buttons "not stable" for a click.
 */
async function submitWithoutJs( page: Page, field: Locator ) {
	await Promise.all( [ page.waitForNavigation(), field.press( 'Enter' ) ] );
}

function collectPageErrors( page: Page ) {
	const errors: string[] = [];
	page.on( 'pageerror', ( error ) => {
		// Cross-document view transitions abort when a form submit navigates: not a form error.
		if ( ! /Transition was skipped/.test( error.message ) ) {
			errors.push( error.message );
		}
	} );
	return errors;
}

test.describe( 'Contact Form 7 widget', () => {
	const PATH = '/contact-form-7-test/';

	test.describe( 'without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );

		test( 're-filled fields show bracket text as typed', async ( { page } ) => {
			await openOrSkip( page, PATH );
			const form = page.locator( '.eael-contact-form-7 form.wpcf7-form' );

			await form.locator( '[name="your-name"]' ).fill( PROBE );
			await form.locator( '[name="your-email"]' ).fill( SERVER_INVALID_EMAIL );
			await form.locator( '[name="your-message"]' ).fill( PROBE );
			await submitWithoutJs( page, form.locator( '[name="your-name"]' ) );

			await expect( page.locator( '.wpcf7-not-valid-tip' ).first() ).toBeVisible();
			await expectProbeNotRendered( page );
			await expect( form.locator( '[name="your-name"]' ) ).toHaveValue( PROBE );
			await expect( form.locator( '[name="your-message"]' ) ).toHaveValue( PROBE );
		} );
	} );

	test( 'submits with JavaScript, checkbox values included', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, PATH );
		const form = page.locator( '.eael-contact-form-7 form.wpcf7-form' );

		await form.locator( '[name="your-name"]' ).fill( 'E2E Tester' );
		await form.locator( '[name="your-email"]' ).fill( 'e2e@example.com' );
		// The checkbox is required: the send only succeeds if `your-topics[]` is posted.
		await form.locator( 'input[name="your-topics[]"][value="Alpha"]' ).check();
		await form.locator( 'input[name="your-topics[]"][value="Beta"]' ).check();
		await form.locator( '[name="your-message"]' ).fill( `Hello ${ PROBE }` );

		const response = page.waitForResponse(
			( r ) => r.url().includes( '/contact-form-7/v1/contact-forms/' ) && 'POST' === r.request().method()
		);
		await form.locator( '[type="submit"]' ).click();

		expect( ( await ( await response ).json() ).status ).toBe( 'mail_sent' );
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );
} );

test.describe( 'weForms widget', () => {
	const PATH = '/weforms-test/';

	test.describe( 'without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );

		test( 'field filled from a query parameter shows bracket text as typed', async ( { page } ) => {
			await openOrSkip( page, `${ PATH }?eael_e2e_msg=${ encodeURIComponent( PROBE ) }` );

			await expectProbeNotRendered( page );
			await expect( page.locator( '.eael-weform-container textarea[name="message"]' ) ).toHaveValue( PROBE );
		} );
	} );

	test( 'submits with JavaScript, sub-fields included', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, PATH );
		const form = page.locator( '.eael-weform-container form' );

		// `name[first]` / `name[last]` are required: the submit only succeeds if both are posted.
		await form.locator( 'input[name="name[first]"]' ).fill( 'E2E' );
		await form.locator( 'input[name="name[last]"]' ).fill( 'Tester' );
		await form.locator( 'input[name="email"]' ).fill( 'e2e@example.com' );
		await form.locator( 'textarea[name="message"]' ).fill( `Hello ${ PROBE }` );

		const response = page.waitForResponse(
			( r ) => r.url().includes( 'admin-ajax.php' ) && ( r.request().postData() ?? '' ).includes( 'weforms_frontend_submit' )
		);
		await form.locator( '[type="submit"]' ).click();

		expect( ( await ( await response ).json() ).success ).toBe( true );
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );
} );

test.describe( 'Caldera Forms widget', () => {
	const PATH = '/caldera-form-test/';

	test.describe( 'without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );

		test( 're-filled fields show bracket text as typed', async ( { page } ) => {
			await openOrSkip( page, PATH );
			const form = page.locator( '.eael-caldera-form form' );

			await form.locator( 'input[type="text"][data-field]' ).nth( 0 ).fill( PROBE );
			await form.locator( 'input[type="text"][data-field]' ).nth( 1 ).fill( PROBE );
			await form.locator( 'input[type="email"][data-field]' ).fill( SERVER_INVALID_EMAIL );
			await form.locator( 'textarea' ).fill( PROBE );
			await submitWithoutJs( page, form.locator( 'input[type="text"][data-field]' ).nth( 0 ) );

			// Caldera redirects back with ?cf_er=… and re-fills the form from the stored attempt.
			await expect( page ).toHaveURL( /cf_er=/ );
			await expectProbeNotRendered( page );
			await expect( form.locator( 'input[type="text"][data-field]' ).nth( 0 ) ).toHaveValue( PROBE );
			await expect( form.locator( 'textarea' ) ).toHaveValue( PROBE );
		} );
	} );

	test( 'submits with JavaScript', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, PATH );
		const form = page.locator( '.eael-caldera-form form' );

		await form.locator( 'input[type="text"][data-field]' ).nth( 0 ).fill( 'E2E' );
		await form.locator( 'input[type="text"][data-field]' ).nth( 1 ).fill( 'Tester' );
		await form.locator( 'input[type="email"][data-field]' ).fill( 'e2e@example.com' );
		await form.locator( 'textarea' ).fill( `Hello ${ PROBE }` );
		await form.locator( '[type="submit"]' ).click();

		await expect( page.locator( '.eael-caldera-form .alert-success' ) ).toBeVisible();
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );
} );

test.describe( 'Gravity Forms widget', () => {
	const PATH = '/gravity-form-test/';

	test.describe( 'without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );

		test( 're-filled fields show bracket text as typed', async ( { page } ) => {
			await openOrSkip( page, PATH );
			const form = page.locator( '.eael-gravity-form form' );

			await form.locator( 'input[name="input_1"]' ).fill( PROBE );
			await form.locator( 'input[name="input_2"]' ).fill( SERVER_INVALID_EMAIL );
			await form.locator( 'textarea[name="input_3"]' ).fill( PROBE );
			await submitWithoutJs( page, form.locator( 'input[name="input_1"]' ) );

			await expect( page.locator( '.gform_validation_errors, .validation_error' ).first() ).toBeVisible();
			await expectProbeNotRendered( page );
			await expect( form.locator( 'input[name="input_1"]' ) ).toHaveValue( PROBE );
			await expect( form.locator( 'textarea[name="input_3"]' ) ).toHaveValue( PROBE );
		} );

		test( 'fields filled from query parameters show bracket text as typed', async ( { page } ) => {
			const value = encodeURIComponent( PROBE );
			await openOrSkip( page, `${ PATH }?eael_e2e_name=${ value }&eael_e2e_msg=${ value }` );
			const form = page.locator( '.eael-gravity-form form' );

			await expectProbeNotRendered( page );
			await expect( form.locator( 'input[name="input_1"]' ) ).toHaveValue( PROBE );
			await expect( form.locator( 'textarea[name="input_3"]' ) ).toHaveValue( PROBE );
		} );
	} );

	test( 'inline scripts run and the form submits with JavaScript', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, PATH );
		const form = page.locator( '.eael-gravity-form form' );

		expect( await page.evaluate( () => typeof ( window as any ).gform ) ).toBe( 'object' );

		await form.locator( 'input[name="input_1"]' ).fill( 'E2E Tester' );
		// Not @example.com: Gravity Forms rejects that domain as spam.
		await form.locator( 'input[name="input_2"]' ).fill( 'e2e@eael-e2e.test' );
		await form.locator( 'input[name="input_4.1"]' ).check();
		await form.locator( 'input[name="input_4.2"]' ).check();
		await form.locator( 'textarea[name="input_3"]' ).fill( `Hello ${ PROBE }` );
		await form.locator( '[type="submit"]' ).click();

		await expect( page.locator( '.gform_confirmation_message' ) ).toBeVisible();
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );
} );

test.describe( 'WPForms widget', () => {
	const PATH = '/wpforms-test/';

	test.describe( 'without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );

		test( 're-filled fields show bracket text as typed', async ( { page } ) => {
			await openOrSkip( page, PATH );
			const form = page.locator( '.eael-wpforms form' );

			await form.locator( 'input[name="wpforms[fields][1]"]' ).fill( PROBE );
			await form.locator( 'input[name="wpforms[fields][3]"]' ).fill( SERVER_INVALID_EMAIL );
			await form.locator( 'textarea[name="wpforms[fields][2]"]' ).fill( PROBE );
			await submitWithoutJs( page, form.locator( 'input[name="wpforms[fields][1]"]' ) );

			await expectProbeNotRendered( page );
			await expect( form.locator( 'input[name="wpforms[fields][1]"]' ) ).toHaveValue( PROBE );
			await expect( form.locator( 'textarea[name="wpforms[fields][2]"]' ) ).toHaveValue( PROBE );
		} );
	} );

	test( 'renders with JavaScript and no page errors', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, PATH );

		await expect( page.locator( '.eael-wpforms form input[name="wpforms[fields][1]"]' ) ).toBeVisible();
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );

	test( 'submits with JavaScript', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, PATH );
		const form = page.locator( '.eael-wpforms form' );

		await form.locator( 'input[name="wpforms[fields][1]"]' ).fill( PROBE );
		await form.locator( 'input[name="wpforms[fields][3]"]' ).fill( 'e2e@example.com' );
		await form.locator( 'textarea[name="wpforms[fields][2]"]' ).fill( PROBE );
		await form.locator( 'button[type="submit"]' ).click();

		await expect( page.locator( '.eael-wpforms .wpforms-confirmation-container-full' ) ).toBeVisible();
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );
} );

test.describe( 'Fluent Forms widget', () => {
	const PATH = '/fluent-form-test/';

	test.describe( 'without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );

		test( 'fields filled from a query parameter show bracket text as typed', async ( { page } ) => {
			await openOrSkip( page, `${ PATH }?eael_e2e_msg=${ encodeURIComponent( PROBE ) }` );
			const form = page.locator( '.eael-fluent-form-wrapper form' );

			await expectProbeNotRendered( page );
			await expect( form.locator( 'input[name="eael_name"]' ) ).toHaveValue( PROBE );
			await expect( form.locator( 'textarea[name="eael_message"]' ) ).toHaveValue( PROBE );
			await expect( form.locator( 'input[name="eael_hidden"]' ) ).toHaveValue( PROBE );
		} );
	} );

	test( 'renders with JavaScript and no page errors', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, `${ PATH }?eael_e2e_msg=${ encodeURIComponent( PROBE ) }` );

		await expect( page.locator( '.eael-fluent-form-wrapper textarea[name="eael_message"]' ) ).toHaveValue( PROBE );
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );

	test( 'submits with JavaScript', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, `${ PATH }?eael_e2e_msg=${ encodeURIComponent( PROBE ) }` );
		const form = page.locator( '.eael-fluent-form-wrapper form' );

		await form.locator( 'button[type="submit"]' ).click();

		await expect( page.locator( '.eael-fluent-form-wrapper .ff-message-success' ) ).toBeVisible();
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );
} );

test.describe( 'Ninja Forms widget', () => {
	const PATH = '/ninja-form-test/';

	test( 'fields filled from a query parameter show bracket text as typed', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, `${ PATH }?eael_e2e_msg=${ encodeURIComponent( PROBE ) }` );
		const form = page.locator( '.eael-ninja-form form' );

		// Ninja Forms builds the fields in the browser from the inline form data.
		await expect( form.locator( 'input.ninja-forms-field[type="text"]' ) ).toHaveValue( PROBE );
		await expect( form.locator( 'textarea.ninja-forms-field' ) ).toHaveValue( PROBE );
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );

	test( 'submits with JavaScript', async ( { page } ) => {
		const errors = collectPageErrors( page );
		await openOrSkip( page, `${ PATH }?eael_e2e_msg=${ encodeURIComponent( PROBE ) }` );
		const form = page.locator( '.eael-ninja-form form' );
		await expect( form.locator( 'textarea.ninja-forms-field' ) ).toHaveValue( PROBE );

		const [ response ] = await Promise.all( [
			page.waitForResponse( ( r ) => r.url().includes( 'admin-ajax.php' ) && ( r.request().postData() || '' ).includes( 'nf_ajax_submit' ) ),
			form.locator( 'input[type="submit"], input[type="button"].ninja-forms-field' ).first().click(),
		] );
		const body = await response.json();

		expect( body.errors ?? [] ).toEqual( [] );
		expect( body.data?.fields ).toBeTruthy();
		await expectProbeNotRendered( page );
		expect( errors ).toEqual( [] );
	} );

	test.describe( 'without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );

		test( 'inline form data keeps bracket text as typed', async ( { page } ) => {
			await openOrSkip( page, `${ PATH }?eael_e2e_msg=${ encodeURIComponent( PROBE ) }` );

			await expectProbeNotRendered( page );
		} );
	} );
} );

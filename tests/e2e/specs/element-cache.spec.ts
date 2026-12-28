/**
 * EA widgets and Elementor's Element Cache.
 *
 * Elementor stores one rendered copy of a page and prints it on later requests.
 * An EA widget whose output belongs to the current request is rendered each time;
 * a widget with fixed markup stays in the stored copy.
 *
 * Pages are seeded by tests/e2e/utils/seed-element-cache.php.
 */
import { readdirSync, readFileSync } from 'fs';
import { join } from 'path';
import { test, expect, type APIRequestContext, type Playwright } from '@playwright/test';

const BASE_URL = 'http://localhost:8888';

const WIDGETS = [
	'adv-tabs',
	'adv-accordion',
	'tooltip',
	'info-box',
	'flip-box',
	'testimonial',
	'dual-color-heading',
	'interactive-circle',
	'data-table',
	'image-accordion',
	'filterable-gallery',
	'cache-active',
	'accordion-posts',
];

// Each test renders several pages with every cache empty.
test.describe.configure( { timeout: 90_000 } );

let admin: APIRequestContext;
let visitor: APIRequestContext;

async function newContext( playwright: Playwright ) {
	return playwright.request.newContext( { baseURL: BASE_URL } );
}

/** The user IDs the [eael_e2e_user] shortcode printed on a page. */
async function usersOn( context: APIRequestContext, slug: string ): Promise< string[] > {
	const response = await context.get( `/${ slug }/` );
	expect( response.status(), `${ slug } is seeded` ).toBe( 200 );
	const html = await response.text();
	expect( html ).not.toContain( '[elementor-element ' );

	return [ ...new Set( [ ...html.matchAll( /user-(\d+)/g ) ].map( ( match ) => match[ 1 ] ) ) ];
}

async function clearCache() {
	expect( ( await visitor.post( '/wp-json/eael-e2e/v1/element-cache/clear' ) ).ok() ).toBe( true );
}

async function storedCopy( slug: string ) {
	return ( await visitor.get( `/wp-json/eael-e2e/v1/element-cache/${ slug }` ) ).json();
}

test.beforeAll( async ( { playwright } ) => {
	visitor = await newContext( playwright );
	admin = await newContext( playwright );
	await admin.get( '/wp-login.php' );
	await admin.post( '/wp-login.php', {
		form: { log: 'admin', pwd: 'password', testcookie: '1' },
	} );
} );

test.afterAll( async () => {
	await admin.dispose();
	await visitor.dispose();
} );

for ( const widget of WIDGETS ) {
	const slug = `element-cache-${ widget }`;

	test( `${ widget }: a shortcode renders for the current user`, async () => {
		await clearCache();
		expect( await usersOn( admin, slug ) ).toEqual( [ '1' ] );
		expect( await usersOn( visitor, slug ) ).toEqual( [ '0' ] );
		expect( ( await storedCopy( slug ) ).stored ).toBe( true );

		await clearCache();
		expect( await usersOn( visitor, slug ) ).toEqual( [ '0' ] );
		expect( await usersOn( admin, slug ) ).toEqual( [ '1' ] );
	} );
}

test( 'widgets with fixed markup stay in the stored copy', async () => {
	await clearCache();
	const first = await ( await visitor.get( '/element-cache-fixed/' ) ).text();
	const second = await ( await visitor.get( '/element-cache-fixed/' ) ).text();

	for ( const text of [ 'Fixed title', 'Fixed text', 'Fixed quote' ] ) {
		expect( first ).toContain( text );
		expect( second ).toContain( text );
	}

	const copy = await storedCopy( 'element-cache-fixed' );
	expect( copy.stored ).toBe( true );
	expect( copy.placeholders ).toBe( 0 );
} );

test( 'saving a page keeps the typed shortcode in post_content', async () => {
	const { post_content: content } = await storedCopy( 'element-cache-saved' );

	expect( content ).toContain( 'Findable words [eael_e2e_user]' );
	expect( await usersOn( visitor, 'element-cache-saved' ) ).toEqual( [ '0' ] );
} );

test( 'saving a page keeps the typed shortcode of a template inside a widget', async () => {
	const { post_content: content } = await storedCopy( 'element-cache-saved-template' );

	expect( content ).toContain( 'Template words [eael_e2e_user]' );
	expect( await usersOn( visitor, 'element-cache-saved-template' ) ).toEqual( [ '0' ] );
	expect( await usersOn( admin, 'element-cache-saved-template' ) ).toEqual( [ '1' ] );
} );

// Element_Cache sees shortcodes, nonces, sidebars, post loops and documents. It cannot
// see a widget that asks for the current user itself, so such a widget must be dynamic.
test( 'cached widgets do not read the current user in their own code', () => {
	const dir = join( __dirname, '../../../includes/Elements' );
	const readsUser = /\b(is_user_logged_in|get_current_user_id|wp_get_current_user|current_user_can)\s*\(|\$_(COOKIE|SESSION)\b/;

	const found = readdirSync( dir )
		.filter( ( file ) => file.endsWith( '.php' ) )
		.filter( ( file ) => {
			const code = readFileSync( join( dir, file ), 'utf8' );

			return code.includes( 'function is_dynamic_content' ) && readsUser.test( code );
		} );

	expect( found, 'return true from is_dynamic_content() when the output depends on the user' ).toEqual( [] );
} );

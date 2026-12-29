/**
 * Listing widgets — stored data stays plain text
 *
 * The post and product listing widgets print stored titles, author display
 * names, excerpts and product names. Elementor places that output inside the
 * page content, which core runs through do_shortcode() again. Bracket text in
 * the stored data must stay plain text there: the `[eael_e2e_probe]` shortcode
 * from tests/e2e/mu-plugins must never render, while the typed brackets still
 * show.
 *
 * Pages, the authored post and the product are seeded by
 * tests/e2e/utils/seed-listing-shortcode.php.
 */
import { test, expect, type Page } from '@playwright/test';

const PROBE_TEXT = 'eael_e2e_probe';

async function openOrSkip( page: Page, path: string ) {
	const response = await page.goto( path );
	test.skip( ! response || 404 === response.status(), `${ path } not seeded` );
}

async function expectBracketTextStaysPlain( page: Page ) {
	// The marker shortcode never runs.
	await expect( page.locator( '.eael-e2e-probe' ) ).toHaveCount( 0 );
	const html = await page.content();
	expect( html ).not.toContain( 'EAEL_E2E_PROBE_RAN' );
	// The widget did render the stored data: the bracket text is on the page,
	// as the literal characters a browser shows (the entities are decoded in the DOM).
	expect( html ).toContain( PROBE_TEXT );
	await expect( page.locator( `text=[${ PROBE_TEXT }]` ).first() ).toBeVisible();
}

const PAGES: Record< string, string > = {
	'Post Grid':       '/listing-post-grid-test/',
	'Post Timeline':   '/listing-post-timeline-test/',
	'Content Ticker':  '/listing-content-ticker-test/',
	'Product Grid':    '/listing-product-grid-test/',
};

for ( const [ name, path ] of Object.entries( PAGES ) ) {
	test( `${ name }: stored bracket text stays plain`, async ( { page } ) => {
		await openOrSkip( page, path );
		await expectBracketTextStaysPlain( page );
	} );
}

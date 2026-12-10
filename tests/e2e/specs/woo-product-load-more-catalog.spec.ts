/**
 * Load More and the catalog
 *
 * Covers the load_more request when it lists products. Its query args come from the
 * request, so the handler adds the catalog rule itself: a product whose Catalog
 * visibility is "Hidden" or "Search results only" is never listed, whatever the request
 * holds. That is the rule of WooCommerce's own shop pages, so a "Shop only" product can be
 * listed. A widget's own args are stricter and also leave "Shop only" products out, and
 * that has to survive the tab of Woo Product Gallery, which rebuilds part of the query.
 *
 * The products, posts and pages are seeded by utils/seed-woo-load-more.php. Its file
 * header has the table of products these tests refer to.
 *
 * Other specs may seed products of their own, so the tests check which seeded products
 * are in an answer and which are not. They do not count products.
 */
import { test, expect, Page } from '@playwright/test';

const AJAX_URL = '/wp-admin/admin-ajax.php';

const GALLERY_PAGE = '/woo-product-gallery-load-more-test/';
const FEATURED_GALLERY_PAGE = '/woo-product-gallery-featured-load-more-test/';
const POST_GRID_PAGE = '/post-grid-load-more-test/';

const BAG = 'EA E2E Outlet Bag';
const BELT = 'EA E2E Outlet Belt';
const BOOTS = 'EA E2E Outlet Boots';
const CAP = 'EA E2E Outlet Cap';
const HIDDEN = 'EA E2E Outlet Hidden Sample';
const SEARCH_ONLY = 'EA E2E Outlet Search Only Sample';
const SHOP_ONLY = 'EA E2E Outlet Shop Only Sample';

const NOTE_ONE = 'EA E2E Note One';
const NOTE_TWO = 'EA E2E Note Two';

const VISIBLE = [ BAG, BELT, BOOTS, CAP ];

// Never part of a product listing, whatever the request asks for.
const OUTSIDE_CATALOG = [ HIDDEN, SEARCH_ONLY ];

// Request args that carry no signature. The search keeps the answer to the seeded products.
const UNSIGNED = 'post_type=product&posts_per_page=50&orderby=title&order=ASC&s=EA E2E Outlet';

// The same, with a tax_query whose top-level relation is OR and one clause every product matches.
const UNSIGNED_OR_WITH_OPEN_CLAUSE =
	UNSIGNED +
	'&tax_query[relation]=OR' +
	'&tax_query[0][taxonomy]=product_tag&tax_query[0][field]=slug' +
	'&tax_query[0][terms][0]=eael-e2e-no-such-tag&tax_query[0][operator]=NOT IN';

// A tax_query that is not a list of clauses at all.
const UNSIGNED_TAX_QUERY_AS_TEXT = UNSIGNED + '&tax_query=abc';

// "any" is narrowed to the public post types, and product is one of them.
const UNSIGNED_ANY_POST_TYPE = 'post_type=any&posts_per_page=50&orderby=title&order=ASC&s=EA E2E Outlet';

type TemplateInfo = { dir: string; file_name: string; name: string };

type LoadMoreContext = {
	args: string;
	widgetId: string;
	pageId: string;
	widgetClass: string;
	template: TemplateInfo;
	nonce: string;
	outletId: string;
};

function expectListed( html: string, names: string[] ) {
	names.forEach( ( name ) => expect( html, `${ name } is listed` ).toContain( name ) );
}

function expectNotListed( html: string, names: string[] ) {
	names.forEach( ( name ) => expect( html, `${ name } is not listed` ).not.toContain( name ) );
}

// Reads what load-more.js reads from the button, and the category tab's term ID.
async function loadMoreContext( page: Page, url: string ): Promise<LoadMoreContext> {
	await page.goto( url );

	const button = page.locator( '.eael-load-more-button' );
	await expect( button ).toHaveCount( 1 );

	const token = await page.request.post( AJAX_URL, { form: { action: 'eael_get_token' } } );

	return {
		args: ( await button.getAttribute( 'data-args' ) ) as string,
		widgetId: ( await button.getAttribute( 'data-widget-id' ) ) as string,
		pageId: ( await button.getAttribute( 'data-page-id' ) ) as string,
		widgetClass: ( await button.getAttribute( 'data-class' ) ) as string,
		template: JSON.parse( ( await button.getAttribute( 'data-template' ) ) as string ),
		nonce: ( await token.json() ).data.nonce,
		// The category's own tab. The "All" tab shares the taxonomy, but its data-id is a JSON list.
		outletId: ( await page.locator( '.eael-cat-tab a[data-taxonomy="product_cat"][data-terms]' ).getAttribute( 'data-id' ) ) as string,
	};
}

async function loadMore(
	page: Page,
	context: LoadMoreContext,
	options: { args?: string; taxonomy?: Record<string, string>; pageNumber?: number } = {}
) {
	const form: Record<string, string> = {
		action: 'load_more',
		class: context.widgetClass,
		args: options.args ?? context.args,
		page: String( options.pageNumber ?? 1 ),
		page_id: context.pageId,
		widget_id: context.widgetId,
		nonce: context.nonce,
		'template_info[dir]': context.template.dir,
		'template_info[file_name]': context.template.file_name,
		'template_info[name]': context.template.name,
	};
	Object.entries( options.taxonomy ?? {} ).forEach( ( [ key, value ] ) => {
		form[ `taxonomy[${ key }]` ] = value;
	} );

	const response = await page.request.post( AJAX_URL, { form } );
	expect( response.status() ).toBe( 200 );

	// A PHP error would also be a 200 once WP_DEBUG prints it, so look at the body.
	const body = await response.text();
	expect( body ).not.toMatch( /Fatal error|Uncaught|critical error on this website/i );

	// The handler answers with the HTML as one JSON string.
	return JSON.parse( body ) as string;
}

// The first pages of one request, joined: enough to see every seeded product it can list.
async function loadMorePages( page: Page, context: LoadMoreContext, options: { args?: string; taxonomy?: Record<string, string> } ) {
	let html = '';
	for ( let pageNumber = 1; pageNumber <= 5; pageNumber++ ) {
		html += await loadMore( page, context, { ...options, pageNumber } );
	}
	return html;
}

// Resolves once a Load More click has been answered.
function loadMoreResponse( page: Page ) {
	return page.waitForResponse(
		( response ) =>
			response.url().includes( 'admin-ajax.php' ) &&
			( response.request().postData() ?? '' ).includes( 'action=load_more' )
	);
}

test.describe( 'Woo Product Gallery Load More', () => {
	test( 'clicking Load More to the end lists the catalog products of the category only', async ( { page } ) => {
		await page.goto( GALLERY_PAGE );

		const gallery = page.locator( '.eael-product-gallery .woocommerce' );
		const button = page.locator( '.eael-load-more-button' );

		// The gallery lists by title, Z to A, two per page. In that order the products outside
		// the catalog come before the visible ones, so a Load More query that forgets the
		// catalog rule returns them on the very first click.
		await expect( gallery ).toContainText( CAP );
		await expect( gallery ).toContainText( BOOTS );

		// Seven products are in the category and two load per click, so five clicks reach the end.
		for ( let click = 0; click < 5 && ( await button.isVisible() ); click++ ) {
			const answered = loadMoreResponse( page );
			await button.click();
			await answered;
			// The button is hidden or removed once an answer brings nothing more. Give the
			// page a moment to do that before looking at the button again.
			await page.waitForTimeout( 300 );
		}

		for ( const name of VISIBLE ) {
			await expect( gallery ).toContainText( name );
		}
		for ( const name of [ ...OUTSIDE_CATALOG, SHOP_ONLY ] ) {
			await expect( gallery ).not.toContainText( name );
		}
	} );

	test( "the widget's args with the category tab keep the widget's own rule", async ( { page } ) => {
		const context = await loadMoreContext( page, GALLERY_PAGE );

		const html = await loadMorePages( page, context, {
			taxonomy: { taxonomy: 'product_cat', field: 'term_id', terms: context.outletId },
		} );

		expectListed( html, VISIBLE );
		expectNotListed( html, [ ...OUTSIDE_CATALOG, SHOP_ONLY ] );
	} );

	test( "the widget's args without a tab list the widget's own products", async ( { page } ) => {
		const context = await loadMoreContext( page, GALLERY_PAGE );

		const html = await loadMorePages( page, context, {} );

		expectListed( html, VISIBLE );
		expectNotListed( html, [ ...OUTSIDE_CATALOG, SHOP_ONLY ] );
	} );

	test( 'the "Featured Products" filter survives the category tab', async ( { page } ) => {
		const context = await loadMoreContext( page, FEATURED_GALLERY_PAGE );

		const html = await loadMorePages( page, context, {
			taxonomy: { taxonomy: 'product_cat', field: 'term_id', terms: context.outletId },
		} );

		expectListed( html, [ CAP ] );
		expectNotListed( html, [ BAG, BELT, BOOTS, ...OUTSIDE_CATALOG, SHOP_ONLY ] );
	} );
} );

test.describe( 'Load More requests without a signature', () => {
	test( 'product args without a tax_query stay inside the catalog', async ( { page } ) => {
		const context = await loadMoreContext( page, GALLERY_PAGE );

		const html = await loadMore( page, context, { args: UNSIGNED } );

		// The catalog rule is the one of the shop pages, so the "Shop only" product is listed.
		expectListed( html, [ ...VISIBLE, SHOP_ONLY ] );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );

	test( 'a top-level OR relation with an open clause stays inside the catalog', async ( { page } ) => {
		const context = await loadMoreContext( page, GALLERY_PAGE );

		const html = await loadMore( page, context, { args: UNSIGNED_OR_WITH_OPEN_CLAUSE } );

		expectListed( html, VISIBLE );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );

	test( 'a tax_query that is not an array is ignored', async ( { page } ) => {
		const context = await loadMoreContext( page, GALLERY_PAGE );

		const html = await loadMore( page, context, { args: UNSIGNED_TAX_QUERY_AS_TEXT } );

		expectListed( html, VISIBLE );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );

	test( 'post type "any" stays inside the catalog', async ( { page } ) => {
		const context = await loadMoreContext( page, GALLERY_PAGE );

		const html = await loadMore( page, context, { args: UNSIGNED_ANY_POST_TYPE } );

		expectListed( html, VISIBLE );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );

	test( 'the category tab on unsigned args stays inside the catalog', async ( { page } ) => {
		const context = await loadMoreContext( page, GALLERY_PAGE );

		const html = await loadMore( page, context, {
			args: 'post_type=product&posts_per_page=50&orderby=title&order=ASC',
			taxonomy: { taxonomy: 'product_cat', field: 'term_id', terms: context.outletId },
		} );

		expectListed( html, [ ...VISIBLE, SHOP_ONLY ] );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );
} );

test.describe( 'Post Grid Load More', () => {
	test( 'still loads the next post', async ( { page } ) => {
		await page.goto( POST_GRID_PAGE );

		const grid = page.locator( '.eael-post-grid' );
		await expect( grid ).toContainText( NOTE_TWO );
		await expect( grid ).not.toContainText( NOTE_ONE );

		const answered = loadMoreResponse( page );
		await page.locator( '.eael-load-more-button' ).click();
		await answered;

		await expect( grid ).toContainText( NOTE_ONE );
		await expect( grid ).toContainText( NOTE_TWO );
	} );
} );

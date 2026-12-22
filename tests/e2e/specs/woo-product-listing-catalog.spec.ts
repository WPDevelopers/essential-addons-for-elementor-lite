/**
 * Product listing AJAX and the catalog
 *
 * Covers the two requests that rebuild a product list after the page has loaded:
 *
 *   - woo_product_pagination_product: numbered pagination of Product Grid
 *   - eael_product_gallery: the category / tag tabs of Woo Product Gallery
 *
 * Both hand the query args of the request to WC_Product_Query. Whatever those args
 * hold, the answer has to stay inside the catalog: a product whose Catalog visibility
 * is "Hidden" or "Search results only" is never listed, and the taxonomy filter of the
 * request keeps narrowing the result.
 *
 * The catalog and the two pages are seeded by utils/seed-woo-catalog.php. Its file
 * header has the table of products these tests refer to.
 *
 * Other specs may seed products of their own, so the tests check which seeded products
 * are in an answer and which are not. They do not count products.
 */
import { test, expect, Page } from '@playwright/test';

const AJAX_URL = '/wp-admin/admin-ajax.php';

const GRID_PAGE = '/woo-product-grid-catalog-test/';
const GALLERY_PAGE = '/woo-product-gallery-catalog-test/';

const SHIRT = 'EA E2E Catalog Shirt';
const HAT = 'EA E2E Catalog Hat';
const SCARF = 'EA E2E Catalog Scarf';
const MUG = 'EA E2E Catalog Mug';
const LAMP = 'EA E2E Catalog Lamp';
const HIDDEN = 'EA E2E Hidden Sample';
const SEARCH_ONLY = 'EA E2E Search Only Sample';

// Never part of a product listing, whatever the request asks for.
const OUTSIDE_CATALOG = [ HIDDEN, SEARCH_ONLY ];

type TemplateInfo = { dir: string; file_name: string; name: string };

// The Woo Product Gallery presets print every product the query returns. The Product
// Grid presets skip a product that is not visible, which would hide what the query did.
const GALLERY_TEMPLATE: TemplateInfo = { dir: 'free', file_name: 'preset-1', name: 'woo-product-gallery' };

// A tax_query that swaps the top-level relation, on top of the widget's own args.
const RELATION_OR = '&tax_query[relation]=OR';

// A tax_query built from scratch: OR, plus one clause every product matches.
const OR_WITH_OPEN_CLAUSE =
	'post_type=product&posts_per_page=100&orderby=title&order=ASC' +
	'&tax_query[relation]=OR' +
	'&tax_query[0][taxonomy]=product_tag&tax_query[0][field]=slug' +
	'&tax_query[0][terms][0]=eael-e2e-no-such-tag&tax_query[0][operator]=NOT IN';

// A tax_query that is not a list of clauses at all.
const TAX_QUERY_AS_TEXT = 'post_type=product&posts_per_page=100&tax_query=abc';

function expectListed( html: string, names: string[] ) {
	names.forEach( ( name ) => expect( html, `${ name } is listed` ).toContain( name ) );
}

function expectNotListed( html: string, names: string[] ) {
	names.forEach( ( name ) => expect( html, `${ name } is not listed` ).not.toContain( name ) );
}

// A PHP error would also be a 200 from admin-ajax.php once WP_DEBUG prints it, so look at the body.
function expectNoPhpError( html: string ) {
	expect( html ).not.toMatch( /Fatal error|Uncaught|critical error on this website/i );
}

function templateFields( key: string, template: TemplateInfo ): Record<string, string> {
	return {
		[ `${ key }[dir]` ]: template.dir,
		[ `${ key }[file_name]` ]: template.file_name,
		[ `${ key }[name]` ]: template.name,
	};
}

/* -------------------------------------------------------------------------- */
/* Product Grid: numbered pagination                                          */
/* -------------------------------------------------------------------------- */

type GridContext = { args: string; widgetId: string; pageId: string; limit: string; template: TemplateInfo; nonce: string };

// Reads what product-grid.js reads from the pagination <nav> before it posts.
async function gridContext( page: Page ): Promise<GridContext> {
	await page.goto( GRID_PAGE );

	const nav = page.locator( '.eael-woo-pagination' );
	await expect( nav ).toBeVisible();

	const token = await page.request.post( AJAX_URL, { form: { action: 'eael_get_token' } } );

	return {
		args: ( await nav.getAttribute( 'data-args' ) ) as string,
		widgetId: ( await nav.getAttribute( 'data-widgetid' ) ) as string,
		pageId: ( await nav.getAttribute( 'data-pageid' ) ) as string,
		limit: ( await nav.getAttribute( 'data-plimit' ) ) as string,
		template: JSON.parse( ( await nav.getAttribute( 'data-template' ) ) as string ),
		nonce: ( await token.json() ).data.nonce,
	};
}

async function paginate(
	page: Page,
	context: GridContext,
	options: { args?: string; number?: number; limit?: number; template?: TemplateInfo } = {}
) {
	const response = await page.request.post( AJAX_URL, {
		form: {
			action: 'woo_product_pagination_product',
			security: context.nonce,
			widget_id: context.widgetId,
			page_id: context.pageId,
			number: String( options.number ?? 1 ),
			limit: String( options.limit ?? context.limit ),
			args: options.args ?? context.args,
			...templateFields( 'templateInfo', options.template ?? context.template ),
		},
	} );

	expect( response.status() ).toBe( 200 );
	const html = await response.text();
	expectNoPhpError( html );
	return html;
}

test.describe( 'Product Grid pagination', () => {
	test( 'page 1 lists the first products of the selected category', async ( { page } ) => {
		await page.goto( GRID_PAGE );

		const grid = page.locator( '.eael-product-grid .products' );
		await expect( grid ).toContainText( HAT );
		await expect( grid ).toContainText( SCARF );
		await expect( grid ).not.toContainText( SHIRT );
		await expect( grid ).not.toContainText( MUG );
	} );

	test( 'clicking page 2 keeps the category filter', async ( { page } ) => {
		await page.goto( GRID_PAGE );

		await page.locator( '.eael-woo-pagination a.page-numbers', { hasText: /^2$/ } ).click();

		const grid = page.locator( '.eael-product-grid .products' );
		await expect( grid ).toContainText( SHIRT );
		await expect( grid ).not.toContainText( HAT );
		await expect( grid ).not.toContainText( MUG );
		await expect( grid ).not.toContainText( LAMP );
		for ( const name of OUTSIDE_CATALOG ) {
			await expect( grid ).not.toContainText( name );
		}
	} );

	test( 'the widget args list the selected category only', async ( { page } ) => {
		const context = await gridContext( page );

		const html = await paginate( page, context, { limit: 100, template: GALLERY_TEMPLATE } );

		expectListed( html, [ SHIRT, HAT, SCARF ] );
		expectNotListed( html, [ MUG, LAMP, ...OUTSIDE_CATALOG ] );
	} );

	test( 'a top-level OR relation does not list products outside the catalog', async ( { page } ) => {
		const context = await gridContext( page );

		const html = await paginate( page, context, {
			args: context.args + RELATION_OR,
			limit: 100,
			template: GALLERY_TEMPLATE,
		} );

		expectListed( html, [ SHIRT, HAT, SCARF ] );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );

	test( 'an OR tax_query with an open clause does not list products outside the catalog', async ( { page } ) => {
		const context = await gridContext( page );

		const html = await paginate( page, context, {
			args: OR_WITH_OPEN_CLAUSE,
			limit: 100,
			template: GALLERY_TEMPLATE,
		} );

		// No category clause in this request, so every catalog product matches.
		expectListed( html, [ SHIRT, HAT, SCARF, MUG, LAMP ] );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );

	test( 'a tax_query that is not an array is ignored', async ( { page } ) => {
		const context = await gridContext( page );

		const html = await paginate( page, context, {
			args: TAX_QUERY_AS_TEXT,
			limit: 100,
			template: GALLERY_TEMPLATE,
		} );

		expectListed( html, [ SHIRT, MUG, LAMP ] );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );
} );

/* -------------------------------------------------------------------------- */
/* Woo Product Gallery: category / tag tabs                                   */
/* -------------------------------------------------------------------------- */

type GalleryContext = {
	args: string;
	widgetId: string;
	pageId: string;
	widgetClass: string;
	template: TemplateInfo;
	nonce: string;
	apparelId: string;
	picksId: string;
};

// Reads what woo-product-gallery.js reads from the tab list before it posts.
async function galleryContext( page: Page ): Promise<GalleryContext> {
	await page.goto( GALLERY_PAGE );

	const tabs = page.locator( '.eael-cat-tab' );
	await expect( tabs ).toBeVisible();

	return {
		args: ( await tabs.getAttribute( 'data-args' ) ) as string,
		widgetId: ( await tabs.getAttribute( 'data-widget' ) ) as string,
		pageId: ( await tabs.getAttribute( 'data-page-id' ) ) as string,
		widgetClass: ( await tabs.getAttribute( 'data-class' ) ) as string,
		template: JSON.parse( ( await tabs.getAttribute( 'data-template' ) ) as string ),
		nonce: ( await tabs.getAttribute( 'data-nonce' ) ) as string,
		apparelId: ( await tabs.locator( 'a[data-taxonomy="product_cat"]' ).getAttribute( 'data-id' ) ) as string,
		picksId: ( await tabs.locator( 'a[data-taxonomy="product_tag"]' ).getAttribute( 'data-id' ) ) as string,
	};
}

async function galleryRequest(
	page: Page,
	context: GalleryContext,
	options: { args?: string; taxonomy?: Record<string, string> } = {}
) {
	const form: Record<string, string> = {
		action: 'eael_product_gallery',
		class: context.widgetClass,
		args: options.args ?? context.args,
		page: '1',
		page_id: context.pageId,
		widget_id: context.widgetId,
		nonce: context.nonce,
		...templateFields( 'template_info', context.template ),
	};
	Object.entries( options.taxonomy ?? {} ).forEach( ( [ key, value ] ) => {
		form[ `taxonomy[${ key }]` ] = value;
	} );

	const response = await page.request.post( AJAX_URL, { form } );

	expect( response.status() ).toBe( 200 );
	const html = await response.text();
	expectNoPhpError( html );
	return html;
}

// Resolves once the gallery has put the answer of a tab click on the page.
function tabResponse( page: Page ) {
	return page.waitForResponse(
		( response ) =>
			response.url().includes( 'admin-ajax.php' ) &&
			( response.request().postData() ?? '' ).includes( 'action=eael_product_gallery' )
	);
}

test.describe( 'Woo Product Gallery tabs', () => {
	test( 'the first render lists the selected category and tag', async ( { page } ) => {
		await page.goto( GALLERY_PAGE );

		const gallery = page.locator( '.eael-product-gallery .woocommerce' );
		for ( const name of [ SHIRT, HAT, SCARF, MUG ] ) {
			await expect( gallery ).toContainText( name );
		}
		for ( const name of [ LAMP, ...OUTSIDE_CATALOG ] ) {
			await expect( gallery ).not.toContainText( name );
		}
	} );

	test( 'the "All" tab lists the same products as the first render', async ( { page } ) => {
		await page.goto( GALLERY_PAGE );

		const tabs = page.locator( '.eael-cat-tab li a' );
		const gallery = page.locator( '.eael-product-gallery .woocommerce' );

		// The "All" tab starts active and ignores a click, so leave it first.
		let answered = tabResponse( page );
		await tabs.filter( { hasText: 'EA E2E Apparel' } ).click();
		await answered;
		await expect( gallery ).not.toContainText( MUG );

		answered = tabResponse( page );
		await tabs.first().click();
		await answered;

		for ( const name of [ SHIRT, HAT, SCARF, MUG ] ) {
			await expect( gallery ).toContainText( name );
		}
		for ( const name of [ LAMP, ...OUTSIDE_CATALOG ] ) {
			await expect( gallery ).not.toContainText( name );
		}
	} );

	test( 'a category tab lists that category only', async ( { page } ) => {
		const context = await galleryContext( page );

		const html = await galleryRequest( page, context, {
			taxonomy: { taxonomy: 'product_cat', field: 'term_id', terms: context.apparelId },
		} );

		expectListed( html, [ SHIRT, HAT, SCARF ] );
		expectNotListed( html, [ MUG, LAMP, ...OUTSIDE_CATALOG ] );
	} );

	test( 'a tag tab lists that tag only', async ( { page } ) => {
		const context = await galleryContext( page );

		const html = await galleryRequest( page, context, {
			taxonomy: { taxonomy: 'product_tag', field: 'term_id', terms_tag: context.picksId },
		} );

		expectListed( html, [ MUG ] );
		expectNotListed( html, [ SHIRT, HAT, SCARF, LAMP, ...OUTSIDE_CATALOG ] );
	} );

	test( 'the "All" tab request lists the selected category and tag only', async ( { page } ) => {
		const context = await galleryContext( page );

		const html = await galleryRequest( page, context, {
			taxonomy: {
				taxonomy: 'product_cat|product_tag',
				field: 'term_id',
				terms: context.apparelId,
				terms_tag: context.picksId,
			},
		} );

		expectListed( html, [ SHIRT, HAT, SCARF, MUG ] );
		expectNotListed( html, [ LAMP, ...OUTSIDE_CATALOG ] );
	} );

	test( 'the widget args list the selected category and tag', async ( { page } ) => {
		const context = await galleryContext( page );

		const html = await galleryRequest( page, context );

		expectListed( html, [ SHIRT, HAT, SCARF, MUG ] );
		expectNotListed( html, [ LAMP, ...OUTSIDE_CATALOG ] );
	} );

	test( 'a top-level OR relation does not list products outside the catalog', async ( { page } ) => {
		const context = await galleryContext( page );

		const html = await galleryRequest( page, context, { args: context.args + RELATION_OR } );

		expectListed( html, [ SHIRT, HAT, SCARF, MUG ] );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );

	test( 'an OR tax_query with an open clause does not list products outside the catalog', async ( { page } ) => {
		const context = await galleryContext( page );

		const html = await galleryRequest( page, context, { args: OR_WITH_OPEN_CLAUSE } );

		// No category or tag clause in this request, so every catalog product matches.
		expectListed( html, [ SHIRT, HAT, SCARF, MUG, LAMP ] );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );

	test( 'a tax_query that is not an array is ignored', async ( { page } ) => {
		const context = await galleryContext( page );

		const html = await galleryRequest( page, context, { args: TAX_QUERY_AS_TEXT } );

		expectListed( html, [ SHIRT, MUG, LAMP ] );
		expectNotListed( html, OUTSIDE_CATALOG );
	} );
} );

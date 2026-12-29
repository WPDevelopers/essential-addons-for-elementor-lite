/**
 * Product Grid, Source = Dynamic, on product archives
 *
 * A Dynamic source has no query of its own: Helper::get_dynamic_args() builds it from the
 * archive being viewed. On the Shop page and on a product search, WooCommerce 11.0+ makes
 * the Shop *page* the queried object. Its post type is "page", and taking the post type
 * from it made the grid query pages and print no product (#1045).
 *
 * The test site has no Elementor Pro "Products Archive" template, so
 * mu-plugins/e2e-dynamic-archive.php prints the seeded page
 * /woo-product-grid-dynamic-test/ inside the archive request when the request sends
 * `eael_e2e_dynamic_archive=1`.
 *
 * The catalog is seeded by utils/seed-woo-catalog.php. Other specs seed products of their
 * own, so the tests check which seeded products are listed. They do not count products.
 */
import { test, expect, APIRequestContext } from '@playwright/test';

const SHIRT = 'EA E2E Catalog Shirt';
const HAT = 'EA E2E Catalog Hat';
const SCARF = 'EA E2E Catalog Scarf';
const MUG = 'EA E2E Catalog Mug';
const LAMP = 'EA E2E Catalog Lamp';

async function archiveHtml( request: APIRequestContext, query: string ): Promise<string> {
	const response = await request.get( `/?${ query }&eael_e2e_dynamic_archive=1` );
	expect( response.status(), `GET /?${ query }` ).toBe( 200 );

	const html = await response.text();
	expect( html ).not.toMatch( /Fatal error|Uncaught|critical error on this website/i );
	expect( html, 'the Dynamic Product Grid is rendered' ).toContain( 'eael-product-grid' );

	return html;
}

function expectListed( html: string, names: string[] ) {
	names.forEach( ( name ) => expect( html, `${ name } is listed` ).toContain( name ) );
}

function expectNotListed( html: string, names: string[] ) {
	names.forEach( ( name ) => expect( html, `${ name } is not listed` ).not.toContain( name ) );
}

test.describe( 'Product Grid with Source = Dynamic', () => {
	test( 'lists the products on the Shop page', async ( { request } ) => {
		const html = await archiveHtml( request, 'post_type=product' );

		expectListed( html, [ SHIRT, HAT, SCARF, MUG, LAMP ] );
	} );

	test( 'lists the matching products on a product search', async ( { request } ) => {
		const html = await archiveHtml( request, 's=Catalog+Shirt&post_type=product' );

		expectListed( html, [ SHIRT ] );
		expectNotListed( html, [ HAT, SCARF, MUG, LAMP ] );
	} );

	test( 'lists nothing on a product search without a match', async ( { request } ) => {
		const html = await archiveHtml( request, 's=eael-e2e-no-such-product&post_type=product' );

		expectNotListed( html, [ SHIRT, HAT, SCARF, MUG, LAMP ] );
	} );

	test( 'keeps listing only the products of a product category', async ( { request } ) => {
		const html = await archiveHtml( request, 'product_cat=eael-e2e-homeware' );

		expectListed( html, [ MUG, LAMP ] );
		expectNotListed( html, [ SHIRT, HAT, SCARF ] );
	} );
} );

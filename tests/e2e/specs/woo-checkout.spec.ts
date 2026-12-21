/**
 * Woo Checkout — order review refresh
 *
 * The widget re-renders its order review over AJAX (woo_checkout_update_order_review)
 * when shipping, coupons or quantities change. These specs check that the refreshed
 * order review matches the first render, and that the endpoint answers with JSON for
 * any shape of request data.
 *
 * Needs WooCommerce (see .wp-env.json) and the seeded /woo-checkout-test/ page and
 * e2e-checkout-product (tests/e2e/utils/seed-woo.php).
 */
import { test, expect, type APIRequestContext, type Page } from '@playwright/test';

const PAGE = '/woo-checkout-test/';
// The theme may typeset the apostrophe on page load (wptexturize); the AJAX refresh doesn't.
const PRODUCT_LABEL = /^Item['’]s name$/;
const PRICE_LABEL = /^Seller['’]s price$/;
const AJAX = '/wp-admin/admin-ajax.php';

async function productId( request: APIRequestContext ): Promise< number > {
	const res = await request.get( '/wp-json/wc/store/v1/products?slug=e2e-checkout-product' );
	expect( res.ok() ).toBeTruthy();
	const products = await res.json();
	expect( products.length ).toBeGreaterThan( 0 );
	return products[ 0 ].id;
}

async function openCheckoutWithCart( page: Page ): Promise< void > {
	const id = await productId( page.request );
	// Adds the product to this browser context's guest cart.
	await page.goto( `/?add-to-cart=${ id }` );
	// The widget script binds its refresh handlers once Elementor's frontend has started.
	await page.goto( PAGE, { waitUntil: 'networkidle' } );
	await expect( page.locator( '.ea-woo-checkout .ea-order-review-table .table-header' ) ).toBeVisible();
}

async function nonce( request: APIRequestContext ): Promise< string > {
	const res = await request.post( AJAX, { form: { action: 'eael_get_token' } } );
	const body = await res.json();
	expect( body.success ).toBeTruthy();
	return body.data.nonce;
}

async function refreshOrderReview( request: APIRequestContext, data: Record< string, string > ) {
	return request.post( AJAX, {
		form: {
			action: 'woo_checkout_update_order_review',
			security: await nonce( request ),
			...data,
		},
	} );
}

test.describe( 'Woo Checkout order review refresh', () => {
	test( 'keeps the table header labels unchanged after a refresh', async ( { page } ) => {
		await openCheckoutWithCart( page );

		const header = page.locator( '.ea-woo-checkout .ea-order-review-table .table-header' );
		await expect( header.locator( '.table-col-1' ) ).toHaveText( PRODUCT_LABEL );
		await expect( header.locator( '.table-col-3' ) ).toHaveText( PRICE_LABEL );

		const refreshed = page.waitForResponse(
			( res ) =>
				res.url().includes( AJAX ) &&
				( res.request().postData() || '' ).includes( 'action=woo_checkout_update_order_review' )
		);
		// Choosing another shipping method is one of the changes the widget refreshes on.
		const methods = page.locator( '.ea-woo-checkout input[name^="shipping_method"]' );
		await expect( methods ).toHaveCount( 2 );
		const unchecked = ( await methods.nth( 0 ).isChecked() ) ? methods.nth( 1 ) : methods.nth( 0 );
		await unchecked.check();
		expect( ( await refreshed ).status() ).toBe( 200 );

		const refreshedHeader = page.locator( '.ea-woo-checkout .ea-order-review-table .table-header' );
		await expect( refreshedHeader.locator( '.table-col-1' ) ).toHaveText( PRODUCT_LABEL );
		await expect( refreshedHeader.locator( '.table-col-2' ) ).toHaveText( 'Qty' );
		await expect( refreshedHeader.locator( '.table-col-3' ) ).toHaveText( PRICE_LABEL );
	} );

	test( 'answers with JSON when the settings are not a list', async ( { request } ) => {
		const res = await refreshOrderReview( request, { orderReviewData: 'default' } );

		expect( res.status() ).toBe( 200 );
		const body = await res.json();
		expect( typeof body.order_review ).toBe( 'string' );
		expect( body.order_review ).toContain( 'ea-checkout-review-order-table' );
	} );

	test( 'uses the default layout when the layout is unknown', async ( { request } ) => {
		const res = await refreshOrderReview( request, {
			'orderReviewData[ea_woo_checkout_layout]': 'not-a-layout',
			'orderReviewData[ea_woo_checkout_table_product_text]': 'Product',
		} );

		expect( res.status() ).toBe( 200 );
		const body = await res.json();
		expect( body.order_review ).toContain( 'table-header' );
		expect( body.order_review ).toContain( '<div class="table-col-1">Product</div>' );
	} );

	test( 'ignores values that are not plain text', async ( { request } ) => {
		const res = await refreshOrderReview( request, {
			'orderReviewData[ea_woo_checkout_layout]': 'default',
			'orderReviewData[ea_woo_checkout_table_product_text][]': 'Product',
		} );

		expect( res.status() ).toBe( 200 );
		const body = await res.json();
		expect( body.order_review ).toContain( '<div class="table-col-1"></div>' );
		expect( body.order_review ).not.toContain( 'Array' );
	} );
} );

/**
 * Woo Checkout — order review refresh
 *
 * The widget re-renders its order review over AJAX (woo_checkout_update_order_review)
 * when shipping, coupons or quantities change. These specs check that the refreshed
 * order review matches the first render, and that the endpoint answers with JSON for
 * any shape of request data.
 *
 * The checkout fields re-fill from the posted form and the customer session, and the
 * Woo Cart widget shows the saved address. Bracket text in those values stays plain
 * text: the `[eael_e2e_probe]` shortcode from tests/e2e/mu-plugins must never render.
 *
 * Needs WooCommerce (see .wp-env.json), the seeded /woo-checkout-test/ and
 * /woo-cart-test/ pages and e2e-checkout-product (tests/e2e/utils/seed-woo.php).
 */
import { test, expect, type APIRequestContext, type Page } from '@playwright/test';

const PAGE = '/woo-checkout-test/';
// The theme may typeset the apostrophe on page load (wptexturize); the AJAX refresh doesn't.
const PRODUCT_LABEL = /^Item['’]s name$/;
const PRICE_LABEL = /^Seller['’]s price$/;
const AJAX = '/wp-admin/admin-ajax.php';
const CART_PAGE = '/woo-cart-test/';
const PROBE = '[eael_e2e_probe]';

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

async function expectProbeNotRendered( page: Page ) {
	await expect( page.locator( '.eael-e2e-probe' ) ).toHaveCount( 0 );
	expect( await page.content() ).not.toContain( 'EAEL_E2E_PROBE_RAN' );
}

/**
 * Post the checkout form back without JavaScript ("Update totals"), with bracket text in
 * some fields. WooCommerce re-fills the form from the post and saves the address to the
 * guest's session. Returns the page WooCommerce answers with.
 */
async function postCheckoutTotals( page: Page ): Promise< string > {
	const checkoutNonce = await page.locator( 'input[name="woocommerce-process-checkout-nonce"]' ).inputValue();
	const res = await page.request.post( PAGE, {
		form: {
			billing_first_name: PROBE,
			billing_address_1: PROBE,
			billing_city: PROBE,
			billing_country: 'US',
			billing_state: 'CA',
			billing_postcode: '90001',
			order_comments: PROBE,
			woocommerce_checkout_update_totals: '1',
			'woocommerce-process-checkout-nonce': checkoutNonce,
		},
	} );
	expect( res.status() ).toBe( 200 );
	return res.text();
}

test.describe( 'Woo Checkout and Woo Cart field text', () => {
	test( 're-filled checkout fields show bracket text as typed', async ( { page, browser } ) => {
		await openCheckoutWithCart( page );
		const html = await postCheckoutTotals( page );

		// Read the answer without running its scripts.
		const view = await browser.newPage( { javaScriptEnabled: false } );
		await view.setContent( html );
		await expectProbeNotRendered( view );
		await expect( view.locator( '.ea-woo-checkout #billing_first_name' ) ).toHaveValue( PROBE );
		await expect( view.locator( '.ea-woo-checkout #billing_address_1' ) ).toHaveValue( PROBE );
		await expect( view.locator( '.ea-woo-checkout #order_comments' ) ).toHaveValue( PROBE );
		await view.close();
	} );

	test( 'cart shows the saved address as typed', async ( { page } ) => {
		await openCheckoutWithCart( page );
		await postCheckoutTotals( page );

		const response = await page.goto( CART_PAGE );
		expect( response?.status() ).toBe( 200 );
		await expect( page.locator( '.eael-woo-cart-wrapper .woocommerce-shipping-destination' ) ).toContainText( `${ PROBE }, ${ PROBE }` );
		await expectProbeNotRendered( page );
	} );

	test( 'cart coupon notice shows the code as typed', async ( { page } ) => {
		await openCheckoutWithCart( page );
		await page.goto( CART_PAGE );
		const cartNonce = await page.locator( 'input[name="woocommerce-cart-nonce"]' ).inputValue();

		// Without JavaScript the coupon form posts to the cart page, which prints the notice.
		const res = await page.request.post( CART_PAGE, {
			form: { coupon_code: PROBE, apply_coupon: '1', 'woocommerce-cart-nonce': cartNonce },
		} );
		expect( res.status() ).toBe( 200 );
		const html = await res.text();
		expect( html ).not.toContain( 'EAEL_E2E_PROBE_RAN' );
		expect( html ).not.toContain( 'eael-e2e-probe' );
		expect( html ).toContain( '&#x5B;eael_e2e_probe&#x5D;' );
	} );

	test( 'cart renders with JavaScript and no page errors', async ( { page } ) => {
		const errors: string[] = [];
		page.on( 'pageerror', ( error ) => errors.push( error.message ) );
		await openCheckoutWithCart( page );

		await page.goto( CART_PAGE, { waitUntil: 'networkidle' } );
		await expect( page.locator( '.eael-woo-cart-wrapper .eael-woo-cart-table' ).first() ).toBeVisible();
		expect( errors ).toEqual( [] );
	} );
} );

/**
 * Add to cart AJAX (eael_product_add_to_cart)
 *
 * Used by the Quick View popup and the Product Carousel "Buy Now" button. Both post
 * the add-to-cart form as jQuery's serializeArray(), so the handler receives a list
 * of { name, value } fields and must keep only the variation attributes the product
 * itself defines.
 *
 * The second half covers eael_ajax_add_to_cart, the handler behind the Woo Add To Cart
 * widget's "AJAX Add to Cart" switch.
 *
 * Both handlers add to the cart the way WooCommerce's own add-to-cart requests do, so a
 * product WooCommerce refuses there (a password-protected one, a second sold-individually
 * one) is refused here too, and the answer carries the WooCommerce notice.
 *
 * These are API-level tests: they post what the buttons post, then read the cart
 * back through the WooCommerce Store API. Products are seeded by utils/seed-woo.php.
 */
import { test, expect, APIRequestContext } from '@playwright/test';

const AJAX_URL = '/wp-admin/admin-ajax.php';

// Set by utils/seed-woo.php on the password-protected products.
const EAEL_E2E_PRODUCT_PASSWORD = 'eael-e2e-password';
const PROTECTED_NOTICE = 'This product is protected and cannot be purchased.';
const CANNOT_PURCHASE_NOTICE = 'Sorry, this product cannot be purchased.';

type Field = { name: string; value: string };
type ProductData = { product_id: number | string; quantity: number | string; variation_id?: number | string };

async function productBySku( request: APIRequestContext, sku: string ) {
	const response = await request.get( '/wp-json/wc/store/v1/products', { params: { sku } } );
	expect( response.ok() ).toBeTruthy();
	const products = await response.json();
	expect( products, `product with SKU ${ sku } is seeded` ).toHaveLength( 1 );
	return products[ 0 ];
}

// For seeded posts the Store API does not list.
async function productIdBySku( request: APIRequestContext, sku: string ): Promise<number> {
	const response = await request.get( '/wp-json/eael-e2e/v1/product-id', { params: { sku } } );
	expect( response.ok() ).toBeTruthy();
	const id = ( await response.json() ).id;
	expect( id, `post with SKU ${ sku } is seeded` ).toBeGreaterThan( 0 );
	return id;
}

async function addToCart( request: APIRequestContext, productData: ProductData[], fields: Field[] ) {
	const token = await request.post( AJAX_URL, { form: { action: 'eael_get_token' } } );
	const nonce = ( await token.json() ).data.nonce;

	const form: Record<string, string> = { action: 'eael_product_add_to_cart', security: nonce };
	productData.forEach( ( item, i ) => {
		Object.entries( item ).forEach( ( [ key, value ] ) => {
			form[ `product_data[${ i }][${ key }]` ] = String( value );
		} );
	} );
	fields.forEach( ( field, i ) => {
		form[ `cart_item_data[${ i }][name]` ] = field.name;
		form[ `cart_item_data[${ i }][value]` ] = field.value;
	} );

	return request.post( AJAX_URL, { form } );
}

// The nonce the Woo Add To Cart widget prints. It is the same for every logged-out visitor,
// and the widget only renders on a product template, so the test mu-plugin hands it out.
async function widgetNonce( request: APIRequestContext ): Promise<string> {
	const response = await request.get( '/wp-json/eael-e2e/v1/woo-add-to-cart-nonce' );
	expect( response.ok() ).toBeTruthy();
	return ( await response.json() ).nonce;
}

// What the Woo Add To Cart widget posts.
async function ajaxAddToCart( request: APIRequestContext, nonce: string, fields: Record<string, string | number> ) {
	const form: Record<string, string> = { action: 'eael_ajax_add_to_cart', nonce };
	Object.entries( fields ).forEach( ( [ key, value ] ) => {
		form[ key ] = String( value );
	} );

	return request.post( AJAX_URL, { form } );
}

// Submits the password form of a protected product, the way a shopper does.
async function enterProductPassword( request: APIRequestContext ) {
	await request.post( '/wp-login.php?action=postpass', {
		form: { post_password: EAEL_E2E_PRODUCT_PASSWORD },
		maxRedirects: 0,
	} );
}

async function cartItems( request: APIRequestContext ) {
	const response = await request.get( '/wp-json/wc/store/v1/cart' );
	expect( response.ok() ).toBeTruthy();
	return ( await response.json() ).items;
}

// Store API returns the chosen attributes as [ { attribute, value } ].
const variationOf = ( item: any ) =>
	Object.fromEntries( item.variation.map( ( entry: any ) => [ entry.attribute.toLowerCase(), entry.value ] ) );

test.describe( 'Add to cart AJAX', () => {
	test( 'adds a simple product', async ( { request } ) => {
		const simple = await productBySku( request, 'eael-e2e-simple' );

		const response = await addToCart(
			request,
			[ { product_id: simple.id, quantity: 2, variation_id: 0 } ],
			[
				{ name: 'quantity', value: '2' },
				{ name: 'add-to-cart', value: String( simple.id ) },
			]
		);
		expect( ( await response.json() ).success ).toBe( true );

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].id ).toBe( simple.id );
		expect( items[ 0 ].quantity ).toBe( 2 );
		expect( items[ 0 ].variation ).toEqual( [] );
	} );

	test( 'adds a variation with the attributes the shopper chose', async ( { request } ) => {
		const variable = await productBySku( request, 'eael-e2e-variable' );
		const variationId = variable.variations[ 0 ].id;

		const response = await addToCart(
			request,
			[ { product_id: variable.id, quantity: 1, variation_id: variationId } ],
			[
				{ name: 'attribute_size', value: 'Small' },
				{ name: 'attribute_color', value: 'Red' },
				{ name: 'quantity', value: '1' },
				{ name: 'add-to-cart', value: String( variable.id ) },
				{ name: 'product_id', value: String( variable.id ) },
				{ name: 'variation_id', value: String( variationId ) },
			]
		);
		expect( ( await response.json() ).success ).toBe( true );

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].id ).toBe( variationId );
		expect( variationOf( items[ 0 ] ) ).toEqual( { size: 'Small', color: 'Red' } );
	} );

	test( 'ignores attribute fields the variation does not define', async ( { request } ) => {
		const variable = await productBySku( request, 'eael-e2e-variable' );
		const variationId = variable.variations[ 0 ].id;

		await addToCart(
			request,
			[ { product_id: variable.id, quantity: 1, variation_id: variationId } ],
			[
				{ name: 'attribute_size', value: 'Small' },
				{ name: 'attribute_color', value: 'Blue' },
				{ name: 'attribute_material', value: 'Cotton' },
				{ name: 'attribute_not_on_this_product', value: 'extra' },
				{ name: 'attribute_Not On This Product', value: 'extra' },
			]
		);

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( variationOf( items[ 0 ] ) ).toEqual( { size: 'Small', color: 'Blue' } );
	} );

	test( 'never attaches attribute fields to a product that is not a variation', async ( { request } ) => {
		const simple = await productBySku( request, 'eael-e2e-simple' );

		// A variation ID that is not a whole number must be read as "no variation".
		await addToCart(
			request,
			[ { product_id: simple.id, quantity: 1, variation_id: 'not-a-number' } ],
			[
				{ name: 'attribute_not_on_this_product', value: 'extra' },
				{ name: 'attribute_Not On This Product', value: 'extra' },
			]
		);

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].id ).toBe( simple.id );
		expect( items[ 0 ].variation ).toEqual( [] );
	} );

	test( 'does not add a product when the variation ID belongs to something else', async ( { request } ) => {
		const simple = await productBySku( request, 'eael-e2e-simple' );
		const variable = await productBySku( request, 'eael-e2e-variable' );

		await addToCart(
			request,
			[ { product_id: simple.id, quantity: 1, variation_id: variable.variations[ 0 ].id } ],
			[ { name: 'attribute_size', value: 'Small' } ]
		);

		expect( await cartItems( request ) ).toHaveLength( 0 );
	} );

	test( 'survives a malformed request', async ( { request } ) => {
		const token = await request.post( AJAX_URL, { form: { action: 'eael_get_token' } } );
		const nonce = ( await token.json() ).data.nonce;

		const response = await request.post( AJAX_URL, {
			form: {
				action: 'eael_product_add_to_cart',
				security: nonce,
				product_data: 'not-a-list',
				'cart_item_data[0]': 'not-a-field',
				'cart_item_data[1][name][]': 'attribute_size',
				'cart_item_data[1][value]': 'Small',
			},
		} );

		expect( response.status() ).toBe( 200 );
		expect( await cartItems( request ) ).toHaveLength( 0 );
	} );
} );

test.describe( 'Add to cart AJAX: products WooCommerce refuses', () => {
	let protectedId: number;
	let protectedVariableId: number;
	let protectedVariationId: number;

	test.beforeEach( async ( { request } ) => {
		const protectedVariable = await productBySku( request, 'eael-e2e-protected-variable' );
		protectedId = ( await productBySku( request, 'eael-e2e-protected' ) ).id;
		protectedVariableId = protectedVariable.id;
		protectedVariationId = protectedVariable.variations[ 0 ].id;
	} );

	test( 'does not add a password-protected product', async ( { request } ) => {
		const response = await addToCart( request, [ { product_id: protectedId, quantity: 1, variation_id: 0 } ], [] );
		const body = await response.json();

		expect( body.success ).toBe( false );
		expect( body.data.notices ).toContain( PROTECTED_NOTICE );
		expect( await cartItems( request ) ).toHaveLength( 0 );
	} );

	test( 'does not add a variation of a password-protected product', async ( { request } ) => {
		const response = await addToCart(
			request,
			[ { product_id: protectedVariableId, quantity: 1, variation_id: protectedVariationId } ],
			[ { name: 'attribute_size', value: 'Small' } ]
		);
		const body = await response.json();

		expect( body.success ).toBe( false );
		expect( body.data.notices ).toContain( PROTECTED_NOTICE );

		// Same when the variation ID is sent as the product ID.
		await addToCart( request, [ { product_id: protectedVariationId, quantity: 1, variation_id: 0 } ], [] );
		expect( await cartItems( request ) ).toHaveLength( 0 );
	} );

	test( 'adds a password-protected product once the password was entered', async ( { request } ) => {
		await enterProductPassword( request );

		const response = await addToCart( request, [ { product_id: protectedId, quantity: 1, variation_id: 0 } ], [] );
		expect( ( await response.json() ).success ).toBe( true );

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].id ).toBe( protectedId );
	} );

	test( 'answers with an error and the notice when nothing was added', async ( { request } ) => {
		const soldIndividually = await productBySku( request, 'eael-e2e-sold-individually' );
		const item = [ { product_id: soldIndividually.id, quantity: 1, variation_id: 0 } ];

		const first = await ( await addToCart( request, item, [] ) ).json();
		expect( first.success ).toBe( true );

		const second = await ( await addToCart( request, item, [] ) ).json();
		expect( second.success ).toBe( false );
		expect( second.data.notices ).toContain( 'You cannot add another' );

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].quantity ).toBe( 1 );

		// The notice went out with the answer: it must not wait for the next page.
		const shop = await request.get( '/?post_type=product' );
		expect( await shop.text() ).not.toContain( 'You cannot add another' );
	} );

	test( 'adds the products it can and reports the ones it cannot', async ( { request } ) => {
		const simple = await productBySku( request, 'eael-e2e-simple' );

		const response = await addToCart(
			request,
			[
				{ product_id: simple.id, quantity: 1, variation_id: 0 },
				{ product_id: protectedId, quantity: 1, variation_id: 0 },
			],
			[]
		);
		const body = await response.json();

		expect( body.success ).toBe( true );
		expect( body.data.notices ).toContain( PROTECTED_NOTICE );

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].id ).toBe( simple.id );
	} );
} );

test.describe( 'Woo Add To Cart widget AJAX (eael_ajax_add_to_cart)', () => {
	let nonce: string;
	let protectedId: number;
	let protectedVariableId: number;
	let protectedVariationId: number;
	let groupedId: number;

	test.beforeEach( async ( { request } ) => {
		nonce = await widgetNonce( request );

		const protectedVariable = await productBySku( request, 'eael-e2e-protected-variable' );
		protectedId = ( await productBySku( request, 'eael-e2e-protected' ) ).id;
		protectedVariableId = protectedVariable.id;
		protectedVariationId = protectedVariable.variations[ 0 ].id;
		groupedId = ( await productBySku( request, 'eael-e2e-grouped' ) ).id;
	} );

	test( 'adds a simple product', async ( { request } ) => {
		const simple = await productBySku( request, 'eael-e2e-simple' );

		const response = await ajaxAddToCart( request, nonce, { product_id: simple.id, product_type: 'simple', quantity: 2 } );
		const body = await response.json();

		expect( body.success ).toBe( true );
		expect( body.data.cart_count ).toBe( 2 );

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].id ).toBe( simple.id );
	} );

	test( 'adds a variation', async ( { request } ) => {
		const variable = await productBySku( request, 'eael-e2e-variable' );
		const variationId = variable.variations[ 0 ].id;

		const response = await ajaxAddToCart( request, nonce, {
			product_id: variable.id,
			product_type: 'variable',
			variation_id: variationId,
			quantity: 1,
			attribute_size: 'Small',
			attribute_color: 'Red',
		} );
		expect( ( await response.json() ).success ).toBe( true );

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].id ).toBe( variationId );
	} );

	test( 'does not add a password-protected product', async ( { request } ) => {
		const response = await ajaxAddToCart( request, nonce, { product_id: protectedId, product_type: 'simple', quantity: 1 } );
		const body = await response.json();

		expect( body.success ).toBe( false );
		expect( body.data.notices ).toContain( PROTECTED_NOTICE );
		expect( await cartItems( request ) ).toHaveLength( 0 );
	} );

	test( 'does not add a variation of a password-protected product', async ( { request } ) => {
		const response = await ajaxAddToCart( request, nonce, {
			product_id: protectedVariableId,
			product_type: 'variable',
			variation_id: protectedVariationId,
			quantity: 1,
			attribute_size: 'Small',
		} );
		const body = await response.json();

		expect( body.success ).toBe( false );
		expect( body.data.notices ).toContain( PROTECTED_NOTICE );
		expect( await cartItems( request ) ).toHaveLength( 0 );
	} );

	test( 'does not add a variation of a password-protected product sent as the product', async ( { request } ) => {
		const simple = await ajaxAddToCart( request, nonce, { product_id: protectedVariationId, product_type: 'simple', quantity: 1 } );
		const simpleBody = await simple.json();
		expect( simpleBody.success ).toBe( false );
		expect( simpleBody.data.notices ).toContain( PROTECTED_NOTICE );

		const grouped = await ajaxAddToCart( request, nonce, {
			product_id: groupedId,
			product_type: 'grouped',
			[ `quantity[${ protectedVariationId }]` ]: 1,
		} );
		const groupedBody = await grouped.json();
		expect( groupedBody.success ).toBe( false );
		expect( groupedBody.data.notices ).toContain( PROTECTED_NOTICE );

		expect( await cartItems( request ) ).toHaveLength( 0 );
	} );

	test( 'does not add a variation without a parent product', async ( { request } ) => {
		const orphanId = await productIdBySku( request, 'eael-e2e-variation-without-parent' );

		const response = await ajaxAddToCart( request, nonce, { product_id: orphanId, product_type: 'simple', quantity: 1 } );
		const body = await response.json();

		expect( body.success ).toBe( false );
		expect( body.data.notices ).toContain( CANNOT_PURCHASE_NOTICE );
		expect( await cartItems( request ) ).toHaveLength( 0 );
	} );

	test( 'adds a password-protected product once the password was entered', async ( { request } ) => {
		await enterProductPassword( request );

		const response = await ajaxAddToCart( request, nonce, { product_id: protectedId, product_type: 'simple', quantity: 1 } );
		expect( ( await response.json() ).success ).toBe( true );

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].id ).toBe( protectedId );
	} );

	test( 'adds the children of a grouped product it can and reports the others', async ( { request } ) => {
		const simple = await productBySku( request, 'eael-e2e-simple' );

		const response = await ajaxAddToCart( request, nonce, {
			product_id: groupedId,
			product_type: 'grouped',
			[ `quantity[${ simple.id }]` ]: 1,
			[ `quantity[${ protectedId }]` ]: 1,
		} );
		const body = await response.json();

		expect( body.success ).toBe( true );
		expect( body.data.notices ).toContain( PROTECTED_NOTICE );

		const items = await cartItems( request );
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].id ).toBe( simple.id );
	} );

	test( 'answers with an error when no child of a grouped product was added', async ( { request } ) => {
		const response = await ajaxAddToCart( request, nonce, {
			product_id: groupedId,
			product_type: 'grouped',
			[ `quantity[${ protectedId }]` ]: 1,
		} );
		const body = await response.json();

		expect( body.success ).toBe( false );
		expect( body.data.notices ).toContain( PROTECTED_NOTICE );
		expect( await cartItems( request ) ).toHaveLength( 0 );
	} );
} );

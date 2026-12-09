/**
 * Add to cart AJAX (eael_product_add_to_cart)
 *
 * Used by the Quick View popup and the Product Carousel "Buy Now" button. Both post
 * the add-to-cart form as jQuery's serializeArray(), so the handler receives a list
 * of { name, value } fields and must keep only the variation attributes the product
 * itself defines.
 *
 * These are API-level tests: they post what the buttons post, then read the cart
 * back through the WooCommerce Store API. Products are seeded by utils/seed-woo.php.
 */
import { test, expect, APIRequestContext } from '@playwright/test';

const AJAX_URL = '/wp-admin/admin-ajax.php';

type Field = { name: string; value: string };
type ProductData = { product_id: number | string; quantity: number | string; variation_id?: number | string };

async function productBySku( request: APIRequestContext, sku: string ) {
	const response = await request.get( '/wp-json/wc/store/v1/products', { params: { sku } } );
	expect( response.ok() ).toBeTruthy();
	const products = await response.json();
	expect( products, `product with SKU ${ sku } is seeded` ).toHaveLength( 1 );
	return products[ 0 ];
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

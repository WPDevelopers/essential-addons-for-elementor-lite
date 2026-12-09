/**
 * Quick View popup: Add to Cart
 *
 * Opens the Quick View popup of a Product Grid card and uses its Add to Cart button,
 * which posts to eael_product_add_to_cart. When the product is not added, the button must
 * leave its loading state and the popup must show the WooCommerce notice.
 *
 * The page is seeded from templates/woo-product-grid.json, the products by
 * utils/seed-woo.php. A sold-individually product is used for the refused request:
 * WooCommerce accepts the first one and refuses the second.
 */
import { test, expect, Page } from '@playwright/test';

async function openQuickView( page: Page, productName: string ) {
	await page.goto( '/woo-product-grid-test/' );

	const card = page.locator( '.eael-product-grid li.product', { hasText: productName } );
	await expect( card ).toHaveCount( 1 );

	// The Quick View icon is only shown while the card is hovered.
	await card.hover();
	await card.locator( '.eael-product-grid-open-popup' ).click();

	const popup = page.locator( '.eael-woo-slider-popup' );
	await expect( popup.locator( '.single_add_to_cart_button' ) ).toBeVisible();
	return popup;
}

test.describe( 'Quick View add to cart', () => {
	test( 'marks the button as added when the product goes into the cart', async ( { page } ) => {
		const popup = await openQuickView( page, 'EA E2E Simple Product' );
		const button = popup.locator( '.single_add_to_cart_button' );

		await button.click();

		await expect( button ).toHaveClass( /eael-addtocart-added/ );
		await expect( button ).not.toHaveClass( /eael-addtocart-loading/ );
		await expect( popup.locator( '.eael-add-to-cart-notices' ) ).toHaveCount( 0 );
	} );

	test( 'shows the notice and stops loading when the product is not added', async ( { page } ) => {
		const popup = await openQuickView( page, 'EA E2E Sold Individually Product' );
		const button = popup.locator( '.single_add_to_cart_button' );

		await button.click();
		await expect( button ).toHaveClass( /eael-addtocart-added/ );

		// WooCommerce refuses a second one in the same cart.
		await button.click();

		const notices = popup.locator( '.eael-add-to-cart-notices' );
		await expect( notices ).toContainText( 'You cannot add another' );
		await expect( button ).not.toHaveClass( /eael-addtocart-loading/ );
		await expect( button ).not.toHaveClass( /eael-addtocart-added/ );

		const cart = await page.request.get( '/wp-json/wc/store/v1/cart' );
		const items = ( await cart.json() ).items;
		expect( items ).toHaveLength( 1 );
		expect( items[ 0 ].quantity ).toBe( 1 );
	} );
} );

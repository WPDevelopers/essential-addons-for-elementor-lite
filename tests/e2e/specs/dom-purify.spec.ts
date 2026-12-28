/**
 * Bundled DOMPurify library
 *
 * Several widgets sanitize HTML in the browser with the copy in
 * assets/front-end/js/lib-view/dom-purify/. This spec checks the version that
 * is loaded on the front end and that a widget using it still renders the
 * author's inline markup.
 */
import { test, expect } from '@playwright/test';

const EXPECTED_VERSION = '3.5.2';

test.describe( 'Bundled DOMPurify library', () => {
	test( `loads DOMPurify ${ EXPECTED_VERSION } on the front end`, async ( { page } ) => {
		await page.goto( '/fancy-text-test/' );

		await page.waitForFunction( () => typeof ( window as any ).DOMPurify?.sanitize === 'function' );
		const version = await page.evaluate( () => ( window as any ).DOMPurify.version );
		expect( version ).toBe( EXPECTED_VERSION );
	} );

	test( 'Fancy Text keeps inline markup in its phrases', async ( { page } ) => {
		await page.goto( '/fancy-text-test/' );

		const strings = page.locator( '.eael-fancy-text-container .eael-fancy-text-strings' );
		await expect( strings.locator( 'strong', { hasText: 'Bold phrase' } ) ).toBeVisible();
		await expect( strings ).toContainText( 'Plain phrase', { timeout: 10000 } );
	} );

	test( 'removes script handlers from sanitized markup', async ( { page } ) => {
		await page.goto( '/fancy-text-test/' );

		await page.waitForFunction( () => typeof ( window as any ).DOMPurify?.sanitize === 'function' );
		const result = await page.evaluate( () => {
			const host = document.createElement( 'div' );
			host.innerHTML = ( window as any ).DOMPurify.sanitize(
				'<b>ok</b><img src="data:," onerror="window.__eaelProbe = 1">'
			);
			document.body.appendChild( host );
			return { html: host.innerHTML };
		} );
		await page.waitForTimeout( 300 );

		expect( result.html ).toContain( '<b>ok</b>' );
		expect( result.html ).not.toContain( 'onerror' );
		expect( await page.evaluate( () => ( window as any ).__eaelProbe ) ).toBeUndefined();
	} );
} );

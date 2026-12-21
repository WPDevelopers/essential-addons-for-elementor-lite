/**
 * Load More — empty Posts Per Page (#1082)
 *
 * With the Posts Per Page field empty, WP_Query shows the site's default number
 * of posts (10). Load More must continue with the next posts, in order, and not
 * bring the first ones again.
 *
 * Seeded by utils/seed-load-more-per-page.php: 12 posts, "EA E2E Paged 01"
 * (newest) to "EA E2E Paged 12".
 */
import { test, expect, Page } from '@playwright/test';

const EXPECTED = Array.from( { length: 12 }, ( _, i ) => String( i + 1 ).padStart( 2, '0' ) );

const WIDGETS = [
	{ name: 'Post Timeline', path: '/post-timeline-empty-per-page-test/' },
	{ name: 'Post Grid', path: '/post-grid-empty-per-page-test/' },
];

async function listedPosts( page: Page ): Promise< string[] > {
	const text = await page.locator( '.eael-post-appender' ).first().innerText();

	return [ ...text.matchAll( /EA E2E Paged (\d{2})/gi ) ].map( ( match ) => match[ 1 ] );
}

for ( const widget of WIDGETS ) {
	test( `${ widget.name } Load More continues after the default page size`, async ( { page } ) => {
		await page.goto( widget.path );

		await expect.poll( () => listedPosts( page ) ).toEqual( EXPECTED.slice( 0, 10 ) );

		const button = page.locator( '.eael-load-more-button' ).first();
		await expect( button ).toBeVisible();
		// dispatchEvent, not click(): with some themes the footer overlaps the Post
		// Timeline button, which is a layout matter outside what this spec checks.
		await button.dispatchEvent( 'click' );

		await expect.poll( () => listedPosts( page ) ).toEqual( EXPECTED );
		await expect( button ).toBeHidden();
	} );
}

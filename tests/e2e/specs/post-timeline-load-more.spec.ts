/**
 * Post Timeline — Load More button stays inside the widget (#1086)
 *
 * In a Section/Column layout the column's widget wrap is a flex container, and
 * with Elementor's optimized markup the timeline sits directly in the widget.
 * A `min-height: 100%` on `.eael-post-timeline` then resolved against the
 * widget's height, which already held the Load More button, so the button
 * overflowed the widget and the content below covered it.
 *
 * Seeded by utils/seed-woo-load-more.php: the timeline lists the two "EA E2E
 * Notes" posts, one per page, with a Text Editor widget below it.
 */
import { test, expect } from '@playwright/test';

test( 'Post Timeline Load More button is inside the widget and can be clicked', async ( { page } ) => {
	await page.goto( '/post-timeline-load-more-test/' );

	const widget = page.locator( '.elementor-widget-eael-post-timeline' );
	const button = widget.locator( '.eael-load-more-button' );
	await expect( button ).toBeVisible();

	const widgetBox = await widget.boundingBox();
	const wrapBox = await widget.locator( '.eael-load-more-button-wrap' ).boundingBox();
	expect( widgetBox ).not.toBeNull();
	expect( wrapBox ).not.toBeNull();
	expect( wrapBox!.y + wrapBox!.height ).toBeLessThanOrEqual( widgetBox!.y + widgetBox!.height + 1 );

	// A plain click: Playwright refuses it when another element covers the button.
	await button.click();
	await expect( widget.locator( '.eael-timeline-post' ) ).toHaveCount( 2 );
} );

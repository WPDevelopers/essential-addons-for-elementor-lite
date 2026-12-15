/**
 * Sticky Video
 *
 * The posts are saved by a Contributor and published by an Administrator (see
 * utils/seed-sticky-video.php). The widget plays a short clip that the test browser
 * records itself, so no media file is kept in the repository.
 *
 * The YouTube and Vimeo checks need the public internet: run them with
 * EAEL_E2E_EXTERNAL=1.
 */
import { test, expect, Browser, Page } from '@playwright/test';

const WIDGET = '.elementor-widget-eael-sticky-video';

let clip: Buffer;

// Lets the autoplay check run without a click: browsers hold back autoplay with sound.
test.use( { launchOptions: { args: [ '--autoplay-policy=no-user-gesture-required' ] } } );

async function recordClip( browser: Browser ): Promise< Buffer > {
	const page = await browser.newPage();
	const base64 = await page.evaluate(
		() =>
			new Promise< string >( ( resolve, reject ) => {
				const canvas = document.createElement( 'canvas' );
				canvas.width = 160;
				canvas.height = 90;
				const context = canvas.getContext( '2d' )!;
				let frame = 0;
				const draw = setInterval( () => {
					context.fillStyle = frame++ % 2 ? '#224' : '#422';
					context.fillRect( 0, 0, 160, 90 );
				}, 50 );
				const recorder = new MediaRecorder( canvas.captureStream( 20 ), {
					mimeType: 'video/mp4;codecs=vp9',
				} );
				const chunks: Blob[] = [];
				recorder.ondataavailable = ( event ) => chunks.push( event.data );
				recorder.onerror = () => reject( new Error( 'Could not record the clip.' ) );
				recorder.onstop = () => {
					clearInterval( draw );
					const reader = new FileReader();
					reader.onload = () => resolve( String( reader.result ).split( ',' )[ 1 ] );
					reader.readAsDataURL( new Blob( chunks, { type: 'video/mp4' } ) );
				};
				recorder.start();
				setTimeout( () => recorder.stop(), 3000 );
			} )
	);
	await page.close();

	return Buffer.from( base64, 'base64' );
}

async function open( page: Page, path: string, clipDelay = 0 ) {
	await page.route( '**/eael-e2e-sample.mp4*', async ( route ) => {
		await new Promise( ( resolve ) => setTimeout( resolve, clipDelay ) );
		await route.fulfill( { status: 200, contentType: 'video/mp4', body: clip } );
	} );
	await page.route( '**/eael-e2e-sample.vtt*', ( route ) =>
		route.fulfill( { status: 200, contentType: 'text/vtt', body: 'WEBVTT\n' } )
	);
	await page.goto( path );
}

const isPaused = ( page: Page, id: string ) =>
	page.evaluate( ( playerId ) => ( document.getElementById( playerId ) as HTMLVideoElement ).paused, id );

test.describe( 'Sticky Video Widget', () => {
	test.beforeAll( async ( { browser } ) => {
		clip = await recordClip( browser );
		expect( clip.length ).toBeGreaterThan( 500 );
	} );

	test( 'builds the player with its controls', async ( { page } ) => {
		await open( page, '/sticky-video-test/' );

		const player = page.locator( `${ WIDGET } .eael-sticky-video-player2 .plyr` );
		await expect( player ).toHaveCount( 1 );
		await expect( player.locator( 'video#eaelsv-player-sv000001' ) ).toHaveCount( 1 );

		for ( const control of [ 'play', 'mute', 'fullscreen' ] ) {
			await expect( player.locator( `.plyr__controls [data-plyr="${ control }"]` ) ).toHaveCount( 1 );
		}
		await expect( player.locator( '.plyr__controls [data-plyr="seek"]' ) ).toHaveCount( 1 );
		await expect( player.locator( '.plyr__controls [data-plyr="volume"]' ) ).toHaveCount( 1 );
		await expect( player.locator( 'button.plyr__control--overlaid' ) ).toHaveCount( 1 );
	} );

	test( 'keeps the loop setting from the widget', async ( { page } ) => {
		await open( page, '/sticky-video-test/' );
		await expect( page.locator( `${ WIDGET } .plyr` ) ).toHaveCount( 1 );

		expect(
			await page.evaluate( () => ( document.getElementById( 'eaelsv-player-sv000001' ) as HTMLVideoElement ).loop )
		).toBe( true );
	} );

	test( 'sticks while playing and scrolled, and the close button returns it', async ( { page } ) => {
		await open( page, '/sticky-video-test/' );

		const box = page.locator( `${ WIDGET } .eael-sticky-video-player2` );
		await page.locator( `${ WIDGET } button.plyr__control--overlaid` ).click();
		await expect.poll( () => isPaused( page, 'eaelsv-player-sv000001' ) ).toBe( false );

		await page.evaluate( () => window.scrollTo( 0, 1500 ) );
		await expect( box ).toHaveClass( /(^|\s)out(\s|$)/ );
		await expect( box ).toHaveCSS( 'position', 'fixed' );

		await box.locator( '.eaelsv-sticky-player-close' ).click();
		await expect( box ).toHaveClass( /(^|\s)in(\s|$)/ );
		await expect.poll( () => isPaused( page, 'eaelsv-player-sv000001' ) ).toBe( true );
	} );

	test( 'plays when the overlay is clicked', async ( { page } ) => {
		await open( page, '/sticky-video-overlay-test/' );

		const overlay = page.locator( `${ WIDGET } .eaelsv-overlay` );
		await expect( overlay ).toBeVisible();
		expect( await isPaused( page, 'eaelsv-player-sv000002' ) ).toBe( true );

		await overlay.click();
		await expect( overlay ).toBeHidden();
		await expect.poll( () => isPaused( page, 'eaelsv-player-sv000002' ) ).toBe( false );
	} );

	test( 'starts playing on its own with autoplay on', async ( { page } ) => {
		// The player starts on the clip's `canplay` event, so the clip must arrive after the
		// player is set up, as a real video does.
		await open( page, '/sticky-video-autoplay-test/', 1500 );
		await expect( page.locator( `${ WIDGET } .plyr` ) ).toHaveCount( 1 );

		await expect.poll( () => isPaused( page, 'eaelsv-player-sv000003' ) ).toBe( false );
	} );

	test( 'builds the player from the markup the widget renders, and only from that', async ( { page } ) => {
		await open( page, '/sticky-video-markup-test/' );

		// The widget's own player is set up.
		const player = page.locator( `${ WIDGET }[data-id="sv000004"] .eael-sticky-video-player2 > .plyr` );
		await expect( player ).toHaveCount( 1 );
		await expect( player.locator( '.plyr__controls [data-plyr="play"]' ) ).toHaveCount( 1 );
		await expect( player.locator( 'source[src^="/eael-e2e-sample.mp4"]' ) ).toHaveCount( 1 );

		// Text-widget markup with the same player id stays as it was typed.
		await expect( page.locator( 'video.eael-e2e-same-id' ) ).toHaveCount( 1 );
		await expect( page.locator( '.plyr video.eael-e2e-same-id' ) ).toHaveCount( 0 );

		// A player has the controls the widget sets and no text tracks.
		await expect( page.locator( '.plyr track' ) ).toHaveCount( 0 );
		await expect( page.locator( '.plyr__controls img' ) ).toHaveCount( 0 );
		await expect( page.locator( '.plyr [role="menu"] img' ) ).toHaveCount( 0 );
		await expect( page.locator( 'html' ) ).not.toHaveAttribute( 'data-eael-e2e-probe' );
	} );

	test( 'renders in the editor preview', async ( { page } ) => {
		test.setTimeout( 120_000 );

		await open( page, '/sticky-video-test/' );
		const postId = await page.locator( '[data-elementor-id]' ).first().getAttribute( 'data-elementor-id' );

		await page.request.post( '/wp-login.php', { form: { log: 'admin', pwd: 'password' } } );
		await page.goto( `/wp-admin/post.php?post=${ postId }&action=elementor` );

		const preview = page.frameLocator( '#elementor-preview-iframe' );
		await expect( preview.locator( `${ WIDGET } .eael-sticky-video-player2 .plyr` ) ).toHaveCount( 1, {
			timeout: 60_000,
		} );
		await expect( preview.locator( `${ WIDGET } .plyr__controls [data-plyr="play"]` ) ).toHaveCount( 1 );
	} );

	test.describe( 'external providers', () => {
		test.skip( ! process.env.EAEL_E2E_EXTERNAL, 'Needs the public internet: set EAEL_E2E_EXTERNAL=1.' );

		test( 'embeds a YouTube video', async ( { page } ) => {
			await open( page, '/sticky-video-youtube-test/' );

			const player = page.locator( `${ WIDGET } .plyr.plyr--youtube` );
			await expect( player ).toHaveCount( 1 );
			await expect( player.locator( 'iframe[src*="uuyXfUDqRZM"]' ) ).toHaveCount( 1, { timeout: 30_000 } );
			await expect( player.locator( '.plyr__controls [data-plyr="play"]' ) ).toHaveCount( 1 );
		} );

		test( 'embeds a Vimeo video', async ( { page } ) => {
			await open( page, '/sticky-video-vimeo-test/' );

			const player = page.locator( `${ WIDGET } .plyr.plyr--vimeo` );
			await expect( player ).toHaveCount( 1 );
			await expect( player.locator( 'iframe[src*="235215203"]' ) ).toHaveCount( 1, { timeout: 30_000 } );
			await expect( player.locator( '.plyr__controls [data-plyr="play"]' ) ).toHaveCount( 1 );
		} );
	} );
} );

/**
 * Sticky Video: YouTube and Vimeo players wait for cookie consent (#1095).
 *
 * The consent posts (utils/seed-sticky-video.php) carry the CSS class
 * eael-e2e-video-consent, which mu-plugins/e2e-setup.php turns into the "consent plugin
 * active" marker. Complianz itself is not installed: each test stubs the browser API it
 * exposes. No request reaches YouTube, Vimeo or the title lookup: they are answered
 * locally and counted. The YouTube IFrame API is replaced by a stub that records the
 * player settings Plyr passes, so the specs can tell whether a player was created and
 * whether it was asked to autoplay.
 */
import { test, expect, Page } from '@playwright/test';

const EXTERNAL = /^https?:\/\/([^/]+\.)?(youtube\.com|youtube-nocookie\.com|ytimg\.com|googlevideo\.com|vimeo\.com|vimeocdn\.com|noembed\.com)\//;

const YT_STUB = `
	window.YT = {
		PlayerState: { UNSTARTED: -1, ENDED: 0, PLAYING: 1, PAUSED: 2, BUFFERING: 3, CUED: 5 },
		Player: function ( id, config ) {
			( window.__eaelYT = window.__eaelYT || [] ).push( config.playerVars || {} );
			this.destroy = function () {};
		},
	};
	if ( typeof window.onYouTubeIframeAPIReady === 'function' ) { window.onYouTubeIframeAPIReady(); }
`;

type Consent = { marketing: boolean; statistics: boolean; services?: Record< string, boolean > };

async function open( page: Page, slug: string, consent: Consent | null ) {
	const requests: string[] = [];
	await page.route( EXTERNAL, ( route ) => {
		const url = route.request().url();
		requests.push( url );
		if ( url.includes( 'youtube.com/iframe_api' ) ) {
			return route.fulfill( { status: 200, contentType: 'text/javascript', body: YT_STUB } );
		}
		return route.fulfill( { status: 200, contentType: 'text/plain', body: '' } );
	} );

	if ( consent ) {
		await page.addInitScript( ( initial ) => {
			const w = window as any;
			w.__eaelConsent = { services: {}, ...initial };
			w.cmplz_has_consent = ( category: string ) => w.__eaelConsent[ category ] === true;
			w.cmplz_has_service_consent = ( service: string, category: string ) =>
				service in w.__eaelConsent.services ? w.__eaelConsent.services[ service ] : w.cmplz_has_consent( category );
			w.cmplz_set_banner_status = ( status: string ) => {
				w.__eaelBannerStatus = status;
			};
		}, consent );
	}

	await page.goto( `/${ slug }/?eael-e2e=consent` );
	await expect( page.locator( '.eael-sticky-video-player2' ).first() ).toBeAttached();
	// Plyr starts on Elementor's frontend init; give it time to ask for its SDK.
	await page.waitForTimeout( 1500 );

	return requests;
}

const panel = ( page: Page ) => page.locator( '.eael-sticky-video-player2 .eael-video-consent' );
const ytPlayers = ( page: Page ) => page.evaluate( () => ( window as any ).__eaelYT || [] );

async function changeConsent( page: Page, next: Partial< Consent >, event = 'cmplz_status_change' ) {
	await page.evaluate(
		( [ values, name ] ) => {
			Object.assign( ( window as any ).__eaelConsent, values );
			document.dispatchEvent( new CustomEvent( name as string ) );
		},
		[ next, event ] as const
	);
}

test.describe( 'Sticky Video cookie consent', () => {
	test( 'consent denied: YouTube loads nothing and shows the consent panel', async ( { page } ) => {
		const requests = await open( page, 'sticky-video-consent-youtube-test', { marketing: false, statistics: false } );

		await expect( panel( page ) ).toBeVisible();
		await expect( panel( page ).locator( 'p' ) ).toContainText( 'blocked until you accept' );
		await expect( page.locator( '.eael-sticky-video-player2' ) ).toHaveClass( /eael-video-consent-blocked/ );
		expect( ( await page.locator( '.eael-sticky-video-player2' ).boundingBox() )!.height ).toBeGreaterThan( 100 );

		await panel( page ).locator( 'button' ).click();
		expect( await page.evaluate( () => ( window as any ).__eaelBannerStatus ) ).toBe( 'show' );

		expect( requests ).toEqual( [] );
	} );

	test( 'consent denied: the sticky player does not float on scroll', async ( { page } ) => {
		await open( page, 'sticky-video-consent-youtube-test', { marketing: false, statistics: false } );
		await page.mouse.wheel( 0, 2500 );
		await page.waitForTimeout( 500 );
		await expect( page.locator( '.eael-sticky-video-player2' ) ).not.toHaveClass( /\bout\b/ );
	} );

	test( 'consent denied: the overlay uncovers the panel and starts nothing', async ( { page } ) => {
		const requests = await open( page, 'sticky-video-consent-overlay-test', { marketing: false, statistics: false } );

		const overlay = page.locator( '.eaelsv-overlay' );
		await expect( overlay ).toBeVisible();
		await overlay.click();
		await expect( overlay ).toBeHidden();
		await expect( panel( page ) ).toBeVisible();

		expect( requests ).toEqual( [] );
	} );

	test( 'consent given: the player loads as before', async ( { page } ) => {
		const requests = await open( page, 'sticky-video-consent-youtube-test', { marketing: true, statistics: true } );

		await expect( panel( page ) ).toHaveCount( 0 );
		expect( requests.some( ( url ) => url.includes( 'youtube.com/iframe_api' ) ) ).toBe( true );
		expect( await ytPlayers( page ) ).toHaveLength( 1 );
	} );

	test( 'consent given later: the player appears and does not autoplay', async ( { page } ) => {
		const requests = await open( page, 'sticky-video-consent-autoplay-test', { marketing: false, statistics: false } );
		await expect( panel( page ) ).toBeVisible();
		expect( requests ).toEqual( [] );

		await changeConsent( page, { marketing: true } );
		await expect( panel( page ) ).toHaveCount( 0 );
		await expect.poll( () => ytPlayers( page ) ).toHaveLength( 1 );
		expect( ( await ytPlayers( page ) )[ 0 ].autoplay ).toBe( 0 );
	} );

	test( 'consent given on load: Autoplay works as before', async ( { page } ) => {
		await open( page, 'sticky-video-consent-autoplay-test', { marketing: true, statistics: true } );
		await expect.poll( () => ytPlayers( page ) ).toHaveLength( 1 );
		expect( ( await ytPlayers( page ) )[ 0 ].autoplay ).toBe( 1 );
	} );

	test( 'overlay clicked while blocked: the player comes up without the overlay', async ( { page } ) => {
		await open( page, 'sticky-video-consent-overlay-test', { marketing: false, statistics: false } );
		await page.locator( '.eaelsv-overlay' ).click();
		await changeConsent( page, { marketing: true } );

		await expect.poll( () => ytPlayers( page ) ).toHaveLength( 1 );
		await expect( page.locator( '.eaelsv-overlay' ) ).toBeHidden();
		await expect( panel( page ) ).toHaveCount( 0 );
	} );

	test( 'consent withdrawn: the player is removed and the panel is back', async ( { page } ) => {
		await open( page, 'sticky-video-consent-youtube-test', { marketing: true, statistics: true } );
		await expect.poll( () => ytPlayers( page ) ).toHaveLength( 1 );

		await changeConsent( page, { marketing: false } );
		await expect( panel( page ) ).toBeVisible();
		// The stub API never reports ready, so Plyr defers destroy(); the player is hidden.
		await expect( page.locator( '.eael-sticky-video-player2 .plyr' ) ).toBeHidden();
	} );

	test( 'per-service consent: YouTube allowed as a service plays', async ( { page } ) => {
		await open( page, 'sticky-video-consent-youtube-test', { marketing: false, statistics: false, services: { youtube: true } } );
		await expect( panel( page ) ).toHaveCount( 0 );
		expect( await ytPlayers( page ) ).toHaveLength( 1 );
	} );

	test( 'Vimeo waits for statistics consent', async ( { page } ) => {
		const requests = await open( page, 'sticky-video-consent-vimeo-test', { marketing: true, statistics: false } );
		await expect( panel( page ) ).toBeVisible();
		expect( requests ).toEqual( [] );

		await changeConsent( page, { statistics: true } );
		await expect( panel( page ) ).toHaveCount( 0 );
		await expect.poll( () => requests.some( ( url ) => url.includes( 'player.vimeo.com' ) ) ).toBe( true );
	} );

	test( 'Complianz script late: blocked first, then the remembered consent applies', async ( { page } ) => {
		const requests = await open( page, 'sticky-video-consent-youtube-test', null );
		await expect( panel( page ).locator( 'p' ) ).toContainText( 'still loading' );
		await expect( panel( page ).locator( 'button' ) ).toBeHidden();
		expect( requests ).toEqual( [] );

		// Complianz loads and reports a category accepted on an earlier visit.
		await page.evaluate( () => {
			const w = window as any;
			w.cmplz_has_consent = () => true;
			document.dispatchEvent( new CustomEvent( 'cmplz_enable_category', { detail: { category: 'marketing' } } ) );
		} );
		await expect.poll( () => ytPlayers( page ) ).toHaveLength( 1 );
		expect( ( await ytPlayers( page ) )[ 0 ].autoplay ).toBe( 0 );
	} );

	test( 'no consent plugin: YouTube loads as before', async ( { page } ) => {
		const requests = await open( page, 'sticky-video-youtube-test', null );
		await expect( panel( page ) ).toHaveCount( 0 );
		expect( requests.some( ( url ) => url.includes( 'youtube.com/iframe_api' ) ) ).toBe( true );
	} );
} );

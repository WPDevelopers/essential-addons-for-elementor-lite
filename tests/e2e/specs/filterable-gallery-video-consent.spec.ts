/**
 * Filterable Gallery: YouTube and Vimeo lightbox players wait for cookie consent (#1050).
 *
 * The page (templates/filterable-gallery-video-consent.json) has two galleries:
 * - #ea410003 carries the CSS class eael-e2e-video-consent, which mu-plugins/e2e-setup.php
 *   turns into the "consent plugin active" marker. Privacy Mode off. Items: image,
 *   YouTube (vertical), Vimeo, and a YouTube item that only arrives with Load More.
 * - #ea410013 has no marker and Privacy Mode on: youtube-nocookie and Vimeo with dnt=1.
 *
 * Complianz itself is not installed: each test stubs the browser API it exposes
 * (cmplz_has_consent, cmplz_has_service_consent, cmplz_set_banner_status). No request
 * reaches YouTube or Vimeo: they are answered locally and counted.
 */
import { test, expect, Page } from '@playwright/test';

const PATH = '/filterable-gallery-video-consent-test/?eael-e2e=consent';
const CONSENT_GALLERY = '.elementor-element-ea410003';
const PRIVACY_GALLERY = '.elementor-element-ea410013';
const VIDEO_HOSTS = /^https?:\/\/([^/]+\.)?(youtube\.com|youtube-nocookie\.com|youtu\.be|vimeo\.com)\//;

type Consent = {
	marketing: boolean;
	statistics: boolean;
	services?: Record< string, boolean >;
};

async function open( page: Page, consent: Consent | null ) {
	const videoRequests: string[] = [];
	await page.route( VIDEO_HOSTS, ( route ) => {
		videoRequests.push( route.request().url() );
		return route.fulfill( { status: 200, contentType: 'text/html', body: '<html><body>player</body></html>' } );
	} );

	if ( consent ) {
		await page.addInitScript( ( initial ) => {
			const w = window as any;
			w.__eaelConsent = { services: {}, ...initial };
			w.cmplz_has_consent = ( category: string ) => w.__eaelConsent[ category ] === true;
			w.cmplz_has_service_consent = ( service: string, category: string ) =>
				service in w.__eaelConsent.services
					? w.__eaelConsent.services[ service ]
					: w.cmplz_has_consent( category );
			w.cmplz_set_banner_status = ( status: string ) => {
				w.__eaelBannerStatus = status;
			};
		}, consent );
	}

	await page.goto( PATH );
	await expect( page.locator( `${ CONSENT_GALLERY } .eael-filterable-gallery-item-wrap` ).first() ).toBeVisible();

	return videoRequests;
}

// Video links carry the repeater item id; image links do not, so 'image' picks the
// first image link of the gallery.
function item( page: Page, gallery: string, id: string ) {
	const selector = 'image' === id ? '.eael-magnific-link:not(.eael-magnific-video-link)' : `.eael-magnific-link[data-id="${ id }"]`;
	return page.locator( `${ gallery } ${ selector }` ).first();
}

async function openItem( page: Page, gallery: string, id: string ) {
	await item( page, gallery, id ).dispatchEvent( 'click' );
	await expect( page.locator( '.mfp-content' ) ).toBeVisible();
}

const scaler = ( page: Page ) => page.locator( '.mfp-content .mfp-iframe-scaler' );
const player = ( page: Page ) => page.locator( '.mfp-content .mfp-iframe' );

async function setConsent( page: Page, consent: Partial< Consent >, event: string ) {
	await page.evaluate(
		( [ next, name ] ) => {
			const w = window as any;
			Object.assign( w.__eaelConsent, next );
			document.dispatchEvent( new CustomEvent( name as string ) );
		},
		[ consent, event ] as const
	);
}

test.describe( 'Filterable Gallery video consent', () => {
	test( 'keeps the real video URL in the link', async ( { page } ) => {
		await open( page, null );
		await expect( item( page, CONSENT_GALLERY, 'i2' ) ).toHaveAttribute( 'href', 'https://www.youtube.com/watch?v=kB4U67tiQLA' );
		await expect( item( page, CONSENT_GALLERY, 'i2' ) ).not.toHaveAttribute( 'data-mfp-src', /./ );
	} );

	test( 'consent denied: YouTube shows the consent panel and loads nothing', async ( { page } ) => {
		const requests = await open( page, { marketing: false, statistics: false } );

		await openItem( page, CONSENT_GALLERY, 'i2' );
		await expect( scaler( page ) ).toHaveClass( /eael-fg-consent-blocked/ );
		await expect( player( page ) ).toHaveAttribute( 'src', 'about:blank' );
		await expect( page.locator( '.eael-fg-consent p' ) ).toContainText( 'blocked until you accept' );

		const button = page.locator( '.eael-fg-consent button' );
		await expect( button ).toHaveText( 'Manage consent' );
		await button.click();
		await expect( page.locator( '.mfp-content' ) ).toHaveCount( 0 );
		expect( await page.evaluate( () => ( window as any ).__eaelBannerStatus ) ).toBe( 'show' );

		expect( requests ).toEqual( [] );
	} );

	test( 'consent denied: gallery arrows and Load More stay blocked', async ( { page } ) => {
		const requests = await open( page, { marketing: false, statistics: false } );

		// Image first, then arrow to the YouTube and Vimeo items.
		await openItem( page, CONSENT_GALLERY, 'image' );
		await page.locator( '.mfp-arrow-right' ).click();
		await expect( player( page ) ).toHaveAttribute( 'src', 'about:blank' );
		await expect( scaler( page ) ).toHaveClass( /eael-fg-consent-blocked/ );
		await page.locator( '.mfp-arrow-right' ).click();
		await expect( player( page ) ).toHaveAttribute( 'src', 'about:blank' );
		await page.keyboard.press( 'Escape' );

		await page.locator( `${ CONSENT_GALLERY } .eael-gallery-load-more` ).click();
		await expect( item( page, CONSENT_GALLERY, 'i4' ) ).toBeAttached();
		await openItem( page, CONSENT_GALLERY, 'i4' );
		await expect( player( page ) ).toHaveAttribute( 'src', 'about:blank' );

		expect( requests ).toEqual( [] );
	} );

	test( 'consent given: YouTube and Vimeo play', async ( { page } ) => {
		const requests = await open( page, { marketing: true, statistics: true } );

		await openItem( page, CONSENT_GALLERY, 'i2' );
		await expect( scaler( page ) ).not.toHaveClass( /eael-fg-consent-blocked/ );
		await expect( player( page ) ).toHaveAttribute( 'src', /youtube\.com\/embed\/kB4U67tiQLA/ );
		await page.locator( '.mfp-arrow-right' ).click();
		await expect( player( page ) ).toHaveAttribute( 'src', /player\.vimeo\.com\/video\/235215203/ );

		expect( requests.some( ( url ) => url.includes( 'youtube.com/embed/' ) ) ).toBe( true );
		expect( requests.some( ( url ) => url.includes( 'player.vimeo.com' ) ) ).toBe( true );
	} );

	test( 'per-service consent overrides the category', async ( { page } ) => {
		// Marketing denied, but YouTube allowed as a service (Complianz placeholder button).
		await open( page, { marketing: false, statistics: false, services: { youtube: true } } );
		await openItem( page, CONSENT_GALLERY, 'i2' );
		await expect( player( page ) ).toHaveAttribute( 'src', /youtube\.com\/embed\// );

		// Vimeo needs statistics consent, which is still denied.
		await page.locator( '.mfp-arrow-right' ).click();
		await expect( player( page ) ).toHaveAttribute( 'src', 'about:blank' );
	} );

	test( 'a denied service blocks even with the category accepted', async ( { page } ) => {
		const requests = await open( page, { marketing: true, statistics: true, services: { youtube: false } } );
		await openItem( page, CONSENT_GALLERY, 'i2' );
		await expect( player( page ) ).toHaveAttribute( 'src', 'about:blank' );
		expect( requests.filter( ( url ) => url.includes( 'youtube' ) ) ).toEqual( [] );
	} );

	test( 'withdrawing consent closes the open player', async ( { page } ) => {
		await open( page, { marketing: true, statistics: true } );
		await openItem( page, CONSENT_GALLERY, 'i2' );
		await expect( player( page ) ).toHaveAttribute( 'src', /youtube\.com\/embed\// );

		await setConsent( page, { marketing: false }, 'cmplz_status_change' );
		await expect( page.locator( '.mfp-content' ) ).toHaveCount( 0 );
	} );

	test( 'consent plugin marked but its script missing: blocked, no button', async ( { page } ) => {
		const requests = await open( page, null );
		await openItem( page, CONSENT_GALLERY, 'i2' );
		await expect( player( page ) ).toHaveAttribute( 'src', 'about:blank' );
		await expect( page.locator( '.eael-fg-consent p' ) ).toContainText( 'still loading' );
		await expect( page.locator( '.eael-fg-consent button' ) ).toBeHidden();
		expect( requests ).toEqual( [] );
	} );

	test( 'no consent plugin: the gallery plays as before', async ( { page } ) => {
		await open( page, null );
		await openItem( page, PRIVACY_GALLERY, 'j1' );
		await expect( scaler( page ) ).not.toHaveClass( /eael-fg-consent-blocked/ );
		await expect( player( page ) ).toHaveAttribute( 'src', /youtube-nocookie\.com\/embed\/kB4U67tiQLA/ );
		await page.locator( '.mfp-arrow-right' ).click();
		await expect( player( page ) ).toHaveAttribute( 'src', /vimeo\.com\/video\/235215203/ );
	} );

	test( 'Complianz present: nocookie YouTube still blocked, Vimeo with dnt=1 allowed', async ( { page } ) => {
		// The gallery has no PHP marker; the Complianz script alone turns the check on.
		await open( page, { marketing: false, statistics: false } );
		await openItem( page, PRIVACY_GALLERY, 'j1' );
		await expect( player( page ) ).toHaveAttribute( 'src', 'about:blank' );
		await page.locator( '.mfp-arrow-right' ).click();
		await expect( scaler( page ) ).not.toHaveClass( /eael-fg-consent-blocked/ );
		// dnt=1 reaches Vimeo as its own parameter, not as "dnt=1?autoplay=1".
		await expect( player( page ) ).toHaveAttribute( 'src', /player\.vimeo\.com\/video\/235215203\?dnt=1&autoplay=1$/ );
	} );

	test( 'vertical layout survives arrow navigation', async ( { page } ) => {
		await open( page, { marketing: true, statistics: true } );
		await openItem( page, CONSENT_GALLERY, 'image' );
		await page.locator( '.mfp-arrow-right' ).click();
		await expect( player( page ) ).toHaveAttribute( 'src', /youtube\.com\/embed\// );
		await expect( page.locator( '.mfp-container' ) ).toHaveClass( /eael-gf-vertical-video-popup/ );
	} );
} );

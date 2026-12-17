/**
 * Load More — query args normalisation
 *
 * The Load More AJAX handler builds a WP_Query from the `args` the page sends.
 * These tests check that date query relations are normalised to AND / OR at
 * every level, that valid relations keep working, and that a malformed
 * relation does not break the request.
 */
import { test, expect, APIRequestContext } from '@playwright/test';

const AJAX = '/wp-admin/admin-ajax.php';

type Context = { nonce: string; pageId: string; widgetId: string; year: number };

async function getContext( request: APIRequestContext ): Promise< Context > {
	const html = await ( await request.get( '/info-box-test/' ) ).text();
	const pageId = html.match( /data-elementor-id="(\d+)"/ )?.[ 1 ] ?? '';
	const widgetId = html.match( /data-id="([0-9a-z]+)"/ )?.[ 1 ] ?? '';
	const token = await ( await request.post( AJAX, { form: { action: 'eael_get_token' } } ) ).json();
	const posts = await ( await request.get( '/?rest_route=/wp/v2/posts&per_page=1' ) ).json();

	return {
		nonce: token.data.nonce,
		pageId,
		widgetId,
		year: new Date( posts[ 0 ].date ).getFullYear(),
	};
}

async function loadMore( request: APIRequestContext, ctx: Context, args: string ) {
	const response = await request.post( AJAX, {
		form: {
			action: 'load_more',
			nonce: ctx.nonce,
			page_id: ctx.pageId,
			widget_id: ctx.widgetId,
			'template_info[dir]': 'lite',
			'template_info[name]': 'Post-Grid',
			'template_info[file_name]': 'default.php',
			eael_e2e_capture_sql: '1',
			args,
		},
	} );
	const sqlHeader = response.headers()[ 'x-eael-e2e-sql' ];

	return {
		status: response.status(),
		body: await response.text(),
		sql: sqlHeader ? Buffer.from( sqlHeader, 'base64' ).toString() : '',
	};
}

function nestedDateArgs( relation: string, year: number ) {
	return new URLSearchParams( {
		post_type: 'post',
		posts_per_page: '1',
		'date_query[0][after]': '1970-01-01',
		'date_query[before][0][year]': '1903',
		'date_query[before][1][year]': String( year ),
		'date_query[before][relation]': relation,
	} ).toString();
}

test.describe( 'Load More query args', () => {
	let ctx: Context;

	test.beforeAll( async ( { request } ) => {
		ctx = await getContext( request );
		expect( ctx.pageId ).not.toBe( '' );
		expect( ctx.widgetId ).not.toBe( '' );
	} );

	test( 'keeps a valid nested date query relation', async ( { request } ) => {
		const or = await loadMore( request, ctx, nestedDateArgs( 'or', ctx.year ) );
		expect( or.body ).toContain( 'eael-grid-post' );

		const and = await loadMore( request, ctx, nestedDateArgs( 'AND', ctx.year ) );
		expect( and.body ).toContain( 'no-posts-found' );
	} );

	test( 'normalises an unknown nested date query relation to AND', async ( { request } ) => {
		const result = await loadMore( request, ctx, nestedDateArgs( 'EAELE2EMARKER', ctx.year ) );

		expect( result.sql ).not.toBe( '' );
		expect( result.sql ).not.toContain( 'EAELE2EMARKER' );
		expect( result.body ).toContain( 'no-posts-found' );
	} );

	test( 'handles a non-string date query relation', async ( { request } ) => {
		const args = 'post_type=post&date_query[0][year]=1903&date_query[relation][]=OR';
		const result = await loadMore( request, ctx, args );

		expect( result.status ).toBe( 200 );
		expect( result.body ).toContain( 'no-posts-found' );
	} );
} );
